<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountDeletionRequestStatus;
use App\Enums\PostQualificationStatus;
use App\Http\Requests\Admin\ActivateSubscriptionRequest;
use App\Http\Requests\Admin\AdministratorStatusRequest;
use App\Http\Requests\Admin\ImportRedditJsonRequest;
use App\Http\Requests\Admin\ManageSubscriptionRequest;
use App\Http\Requests\Admin\ReanalyzePostRequest;
use App\Http\Requests\Admin\RedditPostIndexRequest;
use App\Http\Requests\Admin\RejectAccountDeletionRequest;
use App\Http\Requests\Admin\RoleRequest;
use App\Http\Requests\Admin\StoreAdministratorRequest;
use App\Http\Requests\Admin\SubredditIndexRequest;
use App\Http\Requests\Admin\SubredditRequest;
use App\Http\Requests\Admin\SubredditStatusRequest;
use App\Http\Requests\Admin\SubscriptionPackageRequest;
use App\Http\Requests\Admin\SubscriptionPackageStatusRequest;
use App\Http\Requests\Admin\UpdateAdministratorRequest;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Requests\Admin\UserStatusRequest;
use App\Models\AccountDeletionRequest;
use App\Models\Permission;
use App\Models\RedditPost;
use App\Models\Role;
use App\Models\Subreddit;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_super_administrator_resolves_every_registry_permission(): void
    {
        $admin = $this->adminUser();

        $this->assertTrue($admin->isAdministrator());
        $this->assertTrue($admin->isSuperAdministrator());
        $this->assertTrue($admin->hasRole(Role::SUPER_ADMIN_SLUG));

        foreach (array_keys(config('rbac.permissions')) as $permission) {
            $this->assertTrue(
                $admin->hasPermissionTo($permission),
                "Super administrator should resolve permission [{$permission}]."
            );
            $this->assertTrue(
                Gate::forUser($admin)->allows($permission),
                "Gate should allow permission [{$permission}] for a super administrator."
            );
        }
    }

    public function test_super_administrator_can_access_every_admin_page(): void
    {
        $admin = $this->adminUser();

        $routes = [
            'admin.dashboard',
            'admin.reddit-posts.index',
            'admin.pain-points.index',
            'admin.business-ideas.index',
            'admin.subreddits.index',
            'admin.reddit-import.index',
            'admin.ai-analysis.index',
            'admin.collection-logs.index',
            'admin.users.index',
            'admin.administrators.index',
            'admin.administrators.create',
            'admin.roles.index',
            'admin.roles.create',
            'admin.packages.index',
            'admin.subscriptions.index',
            'admin.account-deletions.index',
            'admin.settings.index',
            'admin.system.status',
            'admin.change-password.edit',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_inactive_super_administrator_is_denied_and_signed_out(): void
    {
        $admin = $this->plainAdminUser(['is_active' => false]);
        $this->assignSuperAdministratorRole($admin);

        $this->assertFalse($admin->isSuperAdministrator());
        $this->assertFalse($admin->hasPermissionTo('dashboard.view'));
        $this->assertFalse(Gate::forUser($admin)->allows('dashboard.view'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_inactive_administrator_receives_json_403_for_ajax(): void
    {
        $admin = $this->plainAdminUser(['is_active' => false]);
        $this->assignSuperAdministratorRole($admin);

        $this->actingAs($admin)
            ->getJson(route('admin.system.status'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertGuest();
    }

    public function test_administrator_without_the_protected_role_is_denied(): void
    {
        $admin = $this->plainAdminUser();

        $this->assertTrue($admin->isAdministrator());
        $this->assertFalse($admin->isSuperAdministrator());
        $this->assertFalse($admin->hasPermissionTo('dashboard.view'));
        $this->assertFalse(Gate::forUser($admin)->allows('dashboard.view'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_privileged_permissions_on_a_custom_role_do_not_grant_super_identity(): void
    {
        $admin = $this->plainAdminUser();
        $role = $this->customRole(['roles.manage', 'admins.manage'], 'Super Administrator');
        $admin->roles()->attach($role, ['assigned_at' => now()]);
        $admin->forgetPermissionCache();

        $this->assertFalse($admin->isSuperAdministrator());
        $this->assertTrue($admin->hasPermissionTo('roles.manage'));
        $this->assertTrue($admin->hasPermissionTo('admins.manage'));
        $this->assertFalse($admin->hasPermissionTo('dashboard.view'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_system_role_flag_is_required_for_super_administrator_identity(): void
    {
        Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->delete();

        $impostor = Role::query()->create([
            'name' => 'Super Administrator',
            'slug' => Role::SUPER_ADMIN_SLUG,
            'is_system' => false,
            'sort_order' => 0,
        ]);

        $admin = $this->plainAdminUser();
        $admin->roles()->attach($impostor, ['assigned_at' => now()]);
        $admin->forgetPermissionCache();

        $this->assertFalse($impostor->isSuperAdmin());
        $this->assertFalse($admin->isSuperAdministrator());
        $this->assertFalse($admin->hasPermissionTo('dashboard.view'));

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_missing_permission_records_fail_closed(): void
    {
        $admin = $this->customAdministrator(['dashboard.view', 'posts.view']);

        Permission::query()->where('slug', 'posts.view')->delete();
        $admin->forgetPermissionCache();

        $this->assertFalse($admin->hasPermissionTo('posts.view'));
        $this->assertFalse(Gate::forUser($admin)->allows('posts.view'));

        $this->actingAs($admin)->get(route('admin.reddit-posts.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_repeated_permission_checks_use_the_memoized_role_graph(): void
    {
        $admin = $this->customAdministrator(['dashboard.view', 'posts.view', 'pain_points.view']);
        $admin->forgetPermissionCache();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertTrue($admin->can('dashboard.view'));
        $this->assertTrue($admin->can('posts.view'));
        $this->assertTrue($admin->can('pain_points.view'));
        $this->assertFalse($admin->can('settings.view'));

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $queryCount);
    }

    public function test_member_assigned_the_super_role_never_gains_administrative_access(): void
    {
        $member = User::factory()->create(['usertype' => 'User']);
        $role = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $member->roles()->attach($role, ['assigned_at' => now()]);
        $member->forgetPermissionCache();

        $this->assertFalse($member->isAdministrator());
        $this->assertFalse($member->isSuperAdministrator());
        $this->assertFalse($member->hasPermissionTo('dashboard.view'));
        $this->assertFalse(Gate::forUser($member)->allows('dashboard.view'));

        $this->actingAs($member)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($member)
            ->get(route('account.show'))
            ->assertOk();
    }

    public function test_system_administrator_can_access_approved_operational_features(): void
    {
        $admin = $this->systemAdministrator();

        $routes = [
            'admin.dashboard',
            'admin.reddit-posts.index',
            'admin.subreddits.index',
            'admin.reddit-import.index',
            'admin.ai-analysis.index',
            'admin.collection-logs.index',
            'admin.system.status',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk();
        }

        $this->assertTrue($admin->hasPermissionTo('posts.delete'));
        $this->assertTrue($admin->hasPermissionTo('subreddits.manage'));
        $this->assertFalse($admin->isSuperAdministrator());
    }

    public function test_system_administrator_can_use_approved_operational_actions(): void
    {
        $admin = $this->systemAdministrator();
        $post = $this->redditPost();
        $subreddit = Subreddit::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('admin.reddit-posts.destroy', $post))
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('reddit_posts', ['id' => $post->getKey()]);

        $this->actingAs($admin)
            ->deleteJson(route('admin.subreddits.destroy', $subreddit))
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('subreddits', ['id' => $subreddit->getKey()]);
    }

    public function test_system_administrator_cannot_access_restricted_features(): void
    {
        $admin = $this->systemAdministrator();
        $member = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();
        $subscription = Subscription::factory()->create(['package_id' => $package->id]);
        $deletion = AccountDeletionRequest::create([
            'user_id' => $member->getKey(),
            'status' => AccountDeletionRequestStatus::Pending,
        ]);

        foreach (['admin.users.index', 'admin.packages.index', 'admin.subscriptions.index', 'admin.account-deletions.index', 'admin.settings.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertForbidden();
        }

        $this->actingAs($admin)->patch(route('admin.users.status', $member), ['is_active' => 0])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.packages.status', $package), ['is_active' => 0])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.subscriptions.activate', $subscription), [])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.subscriptions.reject', $subscription), [])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.subscriptions.cancel', $subscription), [])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.subscriptions.renew', $subscription), [])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.subscriptions.expire'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $deletion))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $deletion), ['rejection_reason' => 'no'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.account-deletions.execute', $deletion))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.settings.update'), [])->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.settings.reveal-api-key'))->assertForbidden();
    }

    public function test_custom_administrator_receives_only_explicitly_assigned_permissions(): void
    {
        $admin = $this->customAdministrator(['dashboard.view', 'posts.view']);
        $post = $this->redditPost();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reddit-posts.index'))->assertOk();

        $this->actingAs($admin)->get(route('admin.subreddits.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.packages.index'))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.reddit-posts.destroy', $post))->assertForbidden();

        $this->assertFalse($admin->hasPermissionTo('posts.delete'));
        $this->assertFalse($admin->hasPermissionTo('settings.view'));
    }

    public function test_multiple_roles_produce_the_union_of_permissions(): void
    {
        $admin = $this->plainAdminUser();
        $first = $this->customRole(['dashboard.view', 'posts.view']);
        $second = $this->customRole(['pain_points.view']);

        $admin->roles()->attach([$first->getKey(), $second->getKey()]);
        $admin->forgetPermissionCache();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reddit-posts.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pain-points.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.business-ideas.index'))->assertForbidden();
    }

    public function test_permission_and_role_revocation_take_effect_immediately(): void
    {
        $admin = $this->customAdministrator(['dashboard.view', 'posts.view']);
        $role = $admin->roles()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.reddit-posts.index'))->assertOk();

        $role->permissions()->detach(
            Permission::query()->where('slug', 'posts.view')->value('id')
        );
        $admin->forgetPermissionCache();

        $this->actingAs($admin)->get(route('admin.reddit-posts.index'))->assertForbidden();

        $admin->roles()->detach($role);
        $admin->forgetPermissionCache();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_unauthorized_get_requests_are_denied_for_direct_urls(): void
    {
        $admin = $this->customAdministrator(['dashboard.view']);
        $package = SubscriptionPackage::factory()->create();

        $this->actingAs($admin)->get(route('admin.subreddits.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.subreddits.show', Subreddit::factory()->create()))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.packages.edit', $package))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertForbidden();
    }

    public function test_unauthorized_post_put_patch_and_delete_requests_are_denied(): void
    {
        $admin = $this->customAdministrator(['dashboard.view']);
        $member = User::factory()->create();
        $subreddit = Subreddit::factory()->create();
        $post = $this->redditPost();
        $package = SubscriptionPackage::factory()->create();

        $this->actingAs($admin)->post(route('admin.subreddits.store'), [])->assertForbidden();
        $this->actingAs($admin)->put(route('admin.subreddits.update', $subreddit), [])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.users.status', $member), ['is_active' => 0])->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.reddit-posts.destroy', $post))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.reddit-posts.bulk-destroy'), ['post_ids' => [$post->getKey()]])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.packages.store'), [])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.packages.status', $package), ['is_active' => 0])->assertForbidden();
    }

    public function test_unauthorized_ajax_operations_return_json_403(): void
    {
        $admin = $this->customAdministrator(['dashboard.view', 'posts.view']);
        $post = $this->redditPost();

        $this->actingAs($admin)
            ->deleteJson(route('admin.reddit-posts.destroy', $post))
            ->assertForbidden()
            ->assertJsonPath('message', 'You do not have permission to perform this action.');

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-posts.reanalyze', $post), ['confirm' => true])
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->actingAs($admin)
            ->postJson(route('admin.settings.reveal-api-key'))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertNotNull($post->fresh());
    }

    public function test_members_cannot_access_admin_routes_or_use_administrative_permissions(): void
    {
        $member = User::factory()->create(['usertype' => 'User']);
        $role = $this->customRole(['dashboard.view', 'users.status']);
        $member->roles()->attach($role, ['assigned_at' => now()]);
        $member->forgetPermissionCache();

        $this->assertFalse($member->hasPermissionTo('dashboard.view'));
        $this->assertFalse(Gate::forUser($member)->allows('dashboard.view'));

        $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($member)->patch(route('admin.users.status', User::factory()->create()), ['is_active' => 0])->assertForbidden();
    }

    public function test_deactivating_an_administrator_revokes_an_existing_session(): void
    {
        $admin = $this->adminUser(['email' => 'session-admin@example.com']);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();

        $admin->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sidebar_hides_unauthorized_items_and_empty_groups(): void
    {
        $admin = $this->customAdministrator(['dashboard.view']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee('Community Posts')
            ->assertDontSee(route('admin.reddit-posts.index'), false)
            ->assertDontSee('Subscription Management')
            ->assertDontSee(route('admin.packages.index'), false);
    }

    public function test_blade_hides_unauthorized_action_buttons(): void
    {
        $member = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();
        $subscription = Subscription::factory()->create([
            'user_id' => $member->getKey(),
            'package_id' => $package->getKey(),
        ]);
        $deletion = AccountDeletionRequest::create([
            'user_id' => $member->getKey(),
            'status' => AccountDeletionRequestStatus::Pending,
        ]);
        $post = $this->redditPost();

        $subscriptionViewer = $this->customAdministrator(['subscriptions.view']);
        $this->actingAs($subscriptionViewer)
            ->get(route('admin.subscriptions.show', $subscription))
            ->assertOk()
            ->assertDontSee(route('admin.subscriptions.activate', $subscription), false)
            ->assertDontSee(route('admin.subscriptions.reject', $subscription), false)
            ->assertDontSee(route('admin.subscriptions.cancel', $subscription), false)
            ->assertDontSee(route('admin.subscriptions.renew', $subscription), false);

        $deletionViewer = $this->customAdministrator(['account_deletions.view']);
        $this->actingAs($deletionViewer)
            ->get(route('admin.account-deletions.show', $deletion))
            ->assertOk()
            ->assertDontSee(route('admin.account-deletions.approve', $deletion), false)
            ->assertDontSee(route('admin.account-deletions.reject', $deletion), false)
            ->assertDontSee(route('admin.account-deletions.execute', $deletion), false);

        $settingsViewer = $this->customAdministrator(['settings.view']);
        $this->actingAs($settingsViewer)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Read-only access')
            ->assertDontSee('Save settings');

        $importViewer = $this->customAdministrator(['imports.view']);
        $this->actingAs($importViewer)
            ->get(route('admin.reddit-import.index'))
            ->assertOk()
            ->assertSee('view-only access')
            ->assertDontSee('data-import-submit', false)
            ->assertDontSee('name="json"', false);

        $postViewer = $this->customAdministrator(['posts.view']);
        $this->actingAs($postViewer)
            ->get(route('admin.reddit-posts.index'))
            ->assertOk()
            ->assertDontSee(route('admin.reddit-posts.bulk-destroy'), false)
            ->assertDontSee('title="Delete post"', false)
            ->assertDontSee('aria-label="Delete ', false);
    }

    public function test_form_requests_enforce_permission_authorization(): void
    {
        $authorizers = [
            ActivateSubscriptionRequest::class => 'subscriptions.approve',
            ImportRedditJsonRequest::class => 'imports.run',
            ManageSubscriptionRequest::class => 'subscriptions.renew',
            ReanalyzePostRequest::class => 'posts.analyze',
            RedditPostIndexRequest::class => 'posts.view',
            RejectAccountDeletionRequest::class => 'account_deletions.reject',
            SubredditIndexRequest::class => 'subreddits.view',
            SubredditRequest::class => 'subreddits.manage',
            SubredditStatusRequest::class => 'subreddits.manage',
            SubscriptionPackageRequest::class => 'packages.manage',
            SubscriptionPackageStatusRequest::class => 'packages.status',
            UpdateSettingsRequest::class => 'settings.update',
            UserStatusRequest::class => 'users.status',
            RoleRequest::class => 'roles.manage',
            StoreAdministratorRequest::class => 'admins.manage',
            UpdateAdministratorRequest::class => 'admins.manage',
            AdministratorStatusRequest::class => 'admins.manage',
        ];

        $denied = $this->customAdministrator(['dashboard.view']);
        $granted = $this->customAdministrator(array_values($authorizers));

        foreach ($authorizers as $class => $permission) {
            $deniedRequest = new $class;
            $deniedRequest->setUserResolver(fn () => $denied);

            $this->assertFalse(
                $deniedRequest->authorize(),
                "FormRequest [{$class}] must deny an administrator without [{$permission}]."
            );

            $grantedRequest = new $class;
            $grantedRequest->setUserResolver(fn () => $granted);

            $this->assertTrue(
                $grantedRequest->authorize(),
                "FormRequest [{$class}] must allow an administrator with [{$permission}]."
            );
        }
    }

    public function test_every_admin_route_is_admin_protected_and_permission_mapped(): void
    {
        $ownAccountRoutes = [
            'admin.change-password.edit',
            'admin.change-password.update',
        ];

        $adminRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'admin.'));

        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $route) {
            $name = (string) $route->getName();
            $middleware = $route->gatherMiddleware();

            $this->assertContains('admin', $middleware, "Route [{$name}] is missing the admin middleware.");

            if (in_array($name, $ownAccountRoutes, true)) {
                continue;
            }

            $permission = collect($middleware)
                ->first(fn ($entry): bool => is_string($entry) && str_starts_with($entry, 'permission:'));

            $this->assertNotNull($permission, "Route [{$name}] is missing permission middleware.");

            foreach (explode(',', Str::after($permission, 'permission:')) as $slug) {
                $this->assertArrayHasKey(
                    $slug,
                    config('rbac.permissions'),
                    "Route [{$name}] references an unknown permission [{$slug}]."
                );
            }
        }
    }

    public function test_guests_are_redirected_from_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->put(route('admin.settings.update'), [])->assertRedirect(route('login'));
    }

    /**
     * @param  list<string>  $permissions
     */
    private function systemAdministrator(): User
    {
        $admin = $this->plainAdminUser();
        $role = Role::query()->where('slug', Role::SYSTEM_ADMIN_SLUG)->firstOrFail();

        $admin->roles()->attach($role, ['assigned_at' => now()]);
        $admin->forgetPermissionCache();

        return $admin;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function customAdministrator(array $permissions): User
    {
        $admin = $this->plainAdminUser();
        $role = $this->customRole($permissions);

        $admin->roles()->attach($role, ['assigned_at' => now()]);
        $admin->forgetPermissionCache();

        return $admin;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function customRole(array $permissions, ?string $name = null): Role
    {
        $role = Role::query()->create([
            'name' => $name ?? 'Custom Role '.Str::upper(Str::random(6)),
            'slug' => 'custom-'.Str::lower(Str::random(10)),
            'is_system' => false,
            'sort_order' => 10,
        ]);

        $role->permissions()->sync(
            Permission::query()->whereIn('slug', $permissions)->pluck('id')->all()
        );

        return $role;
    }

    private function redditPost(): RedditPost
    {
        $subreddit = Subreddit::factory()->create(['name' => 'rbac'.Str::lower(Str::random(6))]);

        return RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => 'rbac'.Str::lower(Str::random(8)),
            'title' => 'Authorization test post',
            'selftext' => 'Content',
            'author' => 'author',
            'score' => 10,
            'num_comments' => 5,
            'permalink' => '/r/'.$subreddit->name.'/comments/rbac/authorization/',
            'post_url' => 'https://www.reddit.com/r/'.$subreddit->name.'/comments/rbac/authorization/',
            'is_self' => true,
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now(),
            'qualification_status' => PostQualificationStatus::Qualified,
        ]);
    }
}
