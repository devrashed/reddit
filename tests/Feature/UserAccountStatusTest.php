<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class UserAccountStatusTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_administrators_can_deactivate_a_member_account_and_notify_the_member(): void
    {
        Notification::fake();

        $admin = $this->adminUser();
        $member = User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.status', $member), ['is_active' => 0])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'User account deactivated.');

        $this->assertFalse($member->fresh()->is_active);

        Notification::assertSentTo(
            $member,
            AccountStatusChangedNotification::class,
            fn (AccountStatusChangedNotification $notification): bool => $notification->isActive === false
        );
    }

    public function test_administrators_can_activate_a_deactivated_member_account_and_notify_the_member(): void
    {
        Notification::fake();

        $admin = $this->adminUser();
        $member = User::factory()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.status', $member), ['is_active' => 1])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'User account activated.');

        $this->assertTrue($member->fresh()->is_active);

        Notification::assertSentTo(
            $member,
            AccountStatusChangedNotification::class,
            fn (AccountStatusChangedNotification $notification): bool => $notification->isActive === true
        );
    }

    public function test_administrator_accounts_cannot_be_deactivated(): void
    {
        Notification::fake();

        $actor = $this->adminUser();
        $target = $this->adminUser(['email' => 'second-admin@example.com']);

        $this->actingAs($actor)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.status', $target), ['is_active' => 0])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('warning', 'Administrator accounts cannot be deactivated.');

        $this->assertTrue($target->fresh()->is_active);
        Notification::assertNothingSent();
    }

    public function test_guests_and_members_cannot_change_account_status(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create(['email' => 'other@example.com']);

        $this->patch(route('admin.users.status', $member), ['is_active' => 0])
            ->assertRedirect(route('login'));

        $this->actingAs($other)
            ->patch(route('admin.users.status', $member), ['is_active' => 0])
            ->assertForbidden();

        $this->assertTrue($member->fresh()->is_active);
    }

    public function test_deactivated_members_cannot_sign_in(): void
    {
        $member = User::factory()->create([
            'email' => 'deactivated@example.com',
            'is_active' => false,
        ]);

        $this->from(route('register', ['tab' => 'login']))
            ->post(route('member.login.store'), [
                'email' => $member->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHasErrors([
                'email' => 'Your account has been deactivated. Please contact the administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_existing_sessions_for_deactivated_members_are_revoked_on_the_next_request(): void
    {
        $member = User::factory()->create(['is_active' => false]);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHasErrors([
                'email' => 'Your account has been deactivated. Please contact the administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_registered_users_page_shows_status_and_action_buttons(): void
    {
        $admin = $this->adminUser();
        User::factory()->create(['name' => 'Active Member']);
        User::factory()->create(['name' => 'Inactive Member', 'is_active' => false]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Active Member')
            ->assertSee('Inactive Member')
            ->assertSee('Active')
            ->assertSee('Deactivated')
            ->assertSee('Deactivate')
            ->assertSee('Activate');
    }

    public function test_status_is_not_changed_or_notified_when_already_in_the_requested_state(): void
    {
        Notification::fake();

        $admin = $this->adminUser();
        $member = User::factory()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.status', $member), ['is_active' => 1])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('warning', 'This account is already active.');

        $this->assertTrue($member->fresh()->is_active);
        Notification::assertNothingSent();
    }
}
