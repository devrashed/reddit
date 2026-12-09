<?php

namespace Tests\Feature;

use App\Enums\AccountDeletionRequestStatus as Status;
use App\Models\AccountDeletionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Notifications\AccountDeletionDecisionNotification;
use App\Notifications\AccountDeletionRequestedNotification;
use App\Notifications\AdminAccountDeletionRequestNotification;
use App\Services\Account\AccountDeletionService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class AccountDeletionRequestTest extends TestCase
{
    use FakesFailingMail, InteractsWithAdmins, RefreshDatabase;

    private function admin(): User
    {
        return $this->adminUser();
    }

    private function submit(User $user, array $overrides = [])
    {
        return $this->actingAs($user)->post(route('account.deletion.store'), $overrides + ['current_password' => 'password', 'confirm' => '1']);
    }

    private function pending(?User $user = null): AccountDeletionRequest
    {
        return AccountDeletionRequest::create(['user_id' => ($user ?? User::factory()->create())->id, 'status' => Status::Pending]);
    }

    // ---------- Member ----------

    public function test_guests_cannot_use_deletion_routes(): void
    {
        $request = $this->pending();

        $this->get(route('account.deletion.show'))->assertRedirect(route('login'));
        $this->post(route('account.deletion.store'), ['current_password' => 'password', 'confirm' => '1'])->assertRedirect(route('login'));
        $this->post(route('account.deletion.cancel', $request))->assertRedirect(route('login'));
        $this->assertSame(Status::Pending, $request->fresh()->status);
    }

    public function test_member_can_submit_a_request_without_losing_the_account(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $member = User::factory()->create();

        $this->submit($member, ['user_id' => 999, 'status' => 'approved', 'reviewed_by' => $admin->id])
            ->assertRedirect(route('account.deletion.show'))->assertSessionHas('success');

        $request = AccountDeletionRequest::sole();
        $this->assertSame($member->id, $request->user_id);
        $this->assertSame(Status::Pending, $request->status);
        $this->assertNull($request->reviewed_by);
        $this->assertNull($request->reviewed_at);
        $this->assertNotNull($request->created_at);

        $member->refresh();
        $this->assertTrue($member->is_active);
        $this->assertNotNull(User::find($member->id));
        Notification::assertSentTo($member, AccountDeletionRequestedNotification::class);
        Notification::assertSentTo($admin, AdminAccountDeletionRequestNotification::class);
    }

    public function test_password_and_confirmation_are_required(): void
    {
        $member = User::factory()->create();

        $this->submit($member, ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->submit($member, ['current_password' => ''])->assertSessionHasErrors('current_password');
        $this->actingAs($member)->post(route('account.deletion.store'), ['current_password' => 'password'])->assertSessionHasErrors('confirm');

        $this->assertSame(0, AccountDeletionRequest::count());
    }

    public function test_duplicate_open_requests_are_prevented(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $member = User::factory()->create();

        $this->submit($member)->assertSessionHasNoErrors();
        $this->submit($member)->assertSessionHasErrors('confirm');
        $this->assertSame(1, AccountDeletionRequest::count());

        // An approved (not yet executed) request also blocks a new one; a rejected one does not.
        AccountDeletionRequest::query()->update(['status' => Status::Approved]);
        $this->submit($member)->assertSessionHasErrors('confirm');
        AccountDeletionRequest::query()->update(['status' => Status::Rejected]);
        $this->submit($member)->assertSessionHasNoErrors();
        $this->assertSame(2, AccountDeletionRequest::count());
    }

    public function test_member_sees_own_status_and_rejection_reason_but_not_others(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        AccountDeletionRequest::create(['user_id' => $member->id, 'status' => Status::Rejected, 'rejection_reason' => 'Open invoice must be settled', 'reviewed_by' => $this->admin()->id, 'reviewed_at' => now()]);
        AccountDeletionRequest::create(['user_id' => $other->id, 'status' => Status::Rejected, 'rejection_reason' => 'Secret reason for other member']);

        $this->actingAs($member)->get(route('account.deletion.show'))->assertOk()
            ->assertSee('Rejected')->assertSee('Open invoice must be settled')
            ->assertDontSee('Secret reason for other member')
            ->assertSee('Submit deletion request');
    }

    public function test_pending_requests_can_be_cancelled_by_the_owner_only(): void
    {
        $member = User::factory()->create();
        $attacker = User::factory()->create();
        $request = $this->pending($member);

        $this->actingAs($attacker)->post(route('account.deletion.cancel', $request))->assertNotFound();
        $this->assertSame(Status::Pending, $request->fresh()->status);

        $this->actingAs($member)->post(route('account.deletion.cancel', $request))->assertSessionHas('success');
        $this->assertSame(Status::Cancelled, $request->fresh()->status);

        // After cancelling, a new request is allowed.
        $this->submit($member)->assertSessionHasNoErrors();
    }

    public function test_approved_and_completed_requests_cannot_be_cancelled_by_members(): void
    {
        $member = User::factory()->create();

        foreach ([Status::Approved, Status::Completed, Status::Rejected] as $status) {
            $request = AccountDeletionRequest::create(['user_id' => $member->id, 'status' => $status]);

            $this->actingAs($member)->post(route('account.deletion.cancel', $request))->assertSessionHasErrors('request');
            $this->assertSame($status, $request->fresh()->status);
        }
    }

    public function test_members_cannot_reach_admin_actions_or_set_their_own_status(): void
    {
        $member = User::factory()->create();
        $request = $this->pending($member);

        $this->actingAs($member)->get(route('admin.account-deletions.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.account-deletions.show', $request))->assertForbidden();
        $this->actingAs($member)->post(route('admin.account-deletions.approve', $request))->assertForbidden();
        $this->actingAs($member)->post(route('admin.account-deletions.reject', $request), ['rejection_reason' => 'x'])->assertForbidden();
        $this->actingAs($member)->put(route('account.deletion.store'), ['status' => 'approved'])->assertStatus(405);

        $this->assertSame(Status::Pending, $request->fresh()->status);
        $this->assertNotNull(User::find($member->id));
    }

    public function test_administrators_cannot_request_deletion(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('account.deletion.show'))->assertRedirect(route('admin.dashboard'));
        $this->submit($admin)->assertForbidden();
        $this->assertSame(0, AccountDeletionRequest::count());
    }

    public function test_deletion_request_is_throttled(): void
    {
        $member = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->submit($member, ['current_password' => 'wrong']);
        }
        $this->submit($member)->assertStatus(429);
    }

    public function test_unverified_members_can_still_request_deletion_when_verification_is_enforced(): void
    {
        config(['auth.email_verification' => true]);
        $member = User::factory()->unverified()->create();

        $this->submit($member)->assertSessionHasNoErrors();
        $this->assertSame(1, AccountDeletionRequest::count());
    }

    public function test_a_mail_failure_does_not_block_the_request(): void
    {
        $this->admin();
        $member = User::factory()->create();
        $this->failMail(message: 'smtp secret-host down');

        $this->submit($member)->assertSessionHas('success');
        $this->assertSame(1, AccountDeletionRequest::count());
    }

    // ---------- Admin ----------

    public function test_admin_can_list_filter_and_view_requests(): void
    {
        $admin = $this->admin();
        $pendingMember = User::factory()->create(['name' => 'Pending Pat']);
        $rejectedMember = User::factory()->create(['name' => 'Rejected Rita']);
        $this->pending($pendingMember);
        AccountDeletionRequest::create(['user_id' => $rejectedMember->id, 'status' => Status::Rejected, 'rejection_reason' => 'Not now', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);

        $this->actingAs($admin)->get(route('admin.account-deletions.index'))->assertOk()->assertSee('Pending Pat')->assertSee('Rejected Rita');
        $this->actingAs($admin)->get(route('admin.account-deletions.index', ['status' => 'pending']))->assertSee('Pending Pat')->assertDontSee('Rejected Rita');
        $this->actingAs($admin)->get(route('admin.account-deletions.index', ['status' => 'bogus']))->assertSessionHasErrors('status');

        $this->actingAs($admin)->get(route('admin.account-deletions.show', AccountDeletionRequest::where('status', 'rejected')->first()))
            ->assertOk()->assertSee('Rejected Rita')->assertSee('Not now')->assertSee($admin->name);
    }

    public function test_admin_can_search_requests_by_member_name_or_email(): void
    {
        $this->pending(User::factory()->create(['name' => 'Alice Findme', 'email' => 'alice@example.com']));
        $this->pending(User::factory()->create(['name' => 'Bob Other', 'email' => 'bob@example.com']));
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.account-deletions.index', ['search' => 'Findme']))
            ->assertSee('Alice Findme')->assertDontSee('Bob Other');
        $this->actingAs($admin)->get(route('admin.account-deletions.index', ['search' => 'bob@example']))
            ->assertSee('Bob Other')->assertDontSee('Alice Findme');
    }

    public function test_show_page_includes_account_and_subscription_info(): void
    {
        $this->seed(SubscriptionPackageSeeder::class);
        $member = User::factory()->unverified()->create(['name' => 'Sub Sam']);
        Subscription::factory()->for($member)->create(['package_id' => SubscriptionPackage::firstOrFail()->id]);

        $this->actingAs($this->admin())->get(route('admin.account-deletions.show', $this->pending($member)))
            ->assertOk()->assertSee('Sub Sam')->assertSee('Email not verified')->assertSee('Active')->assertSee('Approve request');
    }

    public function test_admin_can_approve_a_pending_request_without_deleting_anything(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $member = User::factory()->create();
        $request = $this->pending($member);

        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $request), ['reviewed_by' => 999, 'status' => 'completed'])
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(Status::Approved, $request->status);
        $this->assertSame($admin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);

        $member->refresh();
        $this->assertTrue($member->is_active);
        $this->assertNotNull(User::find($member->id));
        Notification::assertSentTo($member, AccountDeletionDecisionNotification::class);
    }

    public function test_admin_can_reject_with_a_required_reason_visible_to_the_member(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $member = User::factory()->create();
        $request = $this->pending($member);

        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $request), [])->assertSessionHasErrors('rejection_reason');
        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $request), ['rejection_reason' => '   '])->assertSessionHasErrors('rejection_reason');
        $this->assertSame(Status::Pending, $request->fresh()->status);

        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $request), ['rejection_reason' => 'Please settle your open request first.'])
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(Status::Rejected, $request->status);
        $this->assertSame($admin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);
        Notification::assertSentTo($member, AccountDeletionDecisionNotification::class, fn ($n) => $n->toMail($member)->introLines !== [] && in_array('Reason: Please settle your open request first.', $n->toMail($member)->introLines, true));

        $this->actingAs($member)->get(route('account.deletion.show'))->assertSee('Please settle your open request first.');
    }

    public function test_decisions_cannot_be_repeated_or_flipped_through_stale_forms(): void
    {
        $admin = $this->admin();
        $request = $this->pending();

        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $request))->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $request))->assertSessionHasErrors('request');
        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $request), ['rejection_reason' => 'Too late'])->assertSessionHasErrors('request');
        $this->assertSame(Status::Approved, $request->fresh()->status);
        $this->assertNull($request->fresh()->rejection_reason);

        $rejected = $this->pending();
        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $rejected), ['rejection_reason' => 'Not now'])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.account-deletions.reject', $rejected), ['rejection_reason' => 'Again'])->assertSessionHasErrors('request');
        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $rejected))->assertSessionHasErrors('request');
        $this->assertSame('Not now', $rejected->fresh()->rejection_reason);
    }

    public function test_service_rereads_the_request_so_a_stale_model_cannot_overwrite_a_decision(): void
    {
        $service = app(AccountDeletionService::class);
        $first = $this->admin();
        $second = $this->admin();
        $stale = $this->pending();            // both admins hold this "pending" copy
        $service->approve($stale, $first);

        $this->assertSame(Status::Pending, $stale->status);   // the in-memory copy is stale
        $this->expectException(ValidationException::class);

        try {
            $service->reject($stale, $second, 'Too late');
        } finally {
            $this->assertSame(Status::Approved, $stale->fresh()->status);
            $this->assertSame($first->id, $stale->fresh()->reviewed_by);
        }
    }

    public function test_service_refuses_non_admins_and_foreign_cancellations(): void
    {
        $service = app(AccountDeletionService::class);
        $member = User::factory()->create();
        $request = $this->pending();

        try {
            $service->approve($request, $member);
            $this->fail('Non-admin approval should be refused.');
        } catch (AuthorizationException) {
            $this->assertSame(Status::Pending, $request->fresh()->status);
        }

        $this->expectException(AuthorizationException::class);
        $service->cancel($request, $member);
    }

    public function test_other_roles_cannot_use_admin_pages(): void
    {
        $request = $this->pending();

        $this->get(route('admin.account-deletions.index'))->assertRedirect(route('login'));
        $this->post(route('admin.account-deletions.approve', $request))->assertRedirect(route('login'));
        $this->assertSame(Status::Pending, $request->fresh()->status);
    }

    public function test_deactivated_members_get_no_decision_email_and_admin_removal_keeps_the_record(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $member = User::factory()->create(['is_active' => false]);
        $request = $this->pending($member);

        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $request))->assertSessionHas('success');
        Notification::assertNothingSentTo($member);

        $admin->delete();   // reviewed_by is nullOnDelete: the record and decision survive
        $this->assertSame(Status::Approved, $request->fresh()->status);
        $this->assertNull($request->fresh()->reviewed_by);
    }
}
