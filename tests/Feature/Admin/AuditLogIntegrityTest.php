<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class AuditLogIntegrityTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_role_and_administrator_changes_produce_one_audit_event_each(): void
    {
        $actor = $this->adminUser();

        $this->actingAs($actor)->post(route('admin.roles.store'), [
            'name' => 'Audit Role',
            'slug' => 'audit-role',
            'description' => 'Audit test role.',
            'permissions' => ['dashboard.view'],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'audit-role')->firstOrFail();

        $this->actingAs($actor)->put(route('admin.roles.update', $role), [
            'name' => 'Audit Role Updated',
            'slug' => 'audit-role',
            'description' => 'Updated.',
            'permissions' => ['dashboard.view', 'posts.view'],
        ])->assertRedirect(route('admin.roles.index'));

        $this->actingAs($actor)->post(route('admin.administrators.store'), [
            'name' => 'Audited Administrator',
            'email' => 'audited-admin@example.com',
            'password' => 'SecretPassword123',
            'password_confirmation' => 'SecretPassword123',
            'roles' => [$role->getKey()],
            'is_active' => 1,
        ])->assertRedirect(route('admin.administrators.index'));

        $administrator = User::query()->where('email', 'audited-admin@example.com')->firstOrFail();

        $this->actingAs($actor)->put(route('admin.administrators.update', $administrator), [
            'name' => 'Audited Administrator Updated',
            'email' => 'audited-admin@example.com',
            'roles' => [$role->getKey()],
        ])->assertRedirect(route('admin.administrators.index'));

        $this->actingAs($actor)
            ->patch(route('admin.administrators.status', $administrator), ['is_active' => 0])
            ->assertSessionHas('success', 'Administrator account deactivated.');

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'));

        $this->assertSame(1, AdminAuditLog::query()->where('action', 'role.created')->count());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'role.updated')->count());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'role.deleted')->count());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'administrator.created')->count());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'administrator.updated')->count());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'administrator.status_changed')->count());

        $updated = AdminAuditLog::query()->where('action', 'role.updated')->firstOrFail();
        $this->assertSame(['dashboard.view'], $updated->metadata['permissions']['before']);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'posts.view'],
            $updated->metadata['permissions']['after']
        );

        $status = AdminAuditLog::query()->where('action', 'administrator.status_changed')->firstOrFail();
        $this->assertTrue($status->metadata['from']);
        $this->assertFalse($status->metadata['to']);

        $this->assertSame(
            6,
            AdminAuditLog::query()->where('actor_id', $actor->getKey())->count()
        );
    }

    public function test_sensitive_credentials_are_never_stored_in_audit_metadata(): void
    {
        $actor = $this->adminUser();
        $role = $this->customRole(['dashboard.view']);

        $this->actingAs($actor)->post(route('admin.administrators.store'), [
            'name' => 'Secret Administrator',
            'email' => 'secret-admin@example.com',
            'password' => 'SuperSecretPassword123',
            'password_confirmation' => 'SuperSecretPassword123',
            'roles' => [$role->getKey()],
            'is_active' => 1,
        ])->assertRedirect(route('admin.administrators.index'));

        $administrator = User::query()->where('email', 'secret-admin@example.com')->firstOrFail();
        $log = AdminAuditLog::query()->where('action', 'administrator.created')->firstOrFail();
        $encodedMetadata = json_encode($log->metadata, JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('SuperSecretPassword123', $encodedMetadata);
        $this->assertStringNotContainsString($administrator->password, $encodedMetadata);
        $this->assertArrayNotHasKey('password', $log->metadata);
        $this->assertArrayNotHasKey('password_confirmation', $log->metadata);
    }

    public function test_blocked_mutations_do_not_create_success_audit_events(): void
    {
        $super = $this->adminUser(['email' => 'blocked-super-audit@example.com']);

        $this->actingAs($super)
            ->from(route('admin.administrators.index'))
            ->patch(route('admin.administrators.status', $super), ['is_active' => 0])
            ->assertSessionHasErrors('is_active');

        $this->assertSame(0, AdminAuditLog::query()->where('action', 'administrator.status_changed')->count());
        $this->assertSame(0, AdminAuditLog::query()->count());
    }
}
