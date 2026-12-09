<?php

namespace Tests\Feature;

use App\Enums\AccountDeletionRequestStatus as Status;
use App\Models\AccountDeletionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionNotificationLog;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Notifications\AccountDeletionCompletedNotification;
use App\Services\Account\AccountDeletionService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class AccountDeletionExecutionTest extends TestCase
{
    use FakesFailingMail, InteractsWithAdmins, RefreshDatabase;

    private function admin(): User
    {
        return $this->adminUser();
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['name' => 'Real Person', 'email' => 'real.person@example.com']);
    }

    private function requestFor(User $member, Status $status = Status::Approved): AccountDeletionRequest
    {
        return AccountDeletionRequest::create(['user_id' => $member->id, 'status' => $status]);
    }

    private function addSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'ip_address' => '127.0.0.1', 'user_agent' => 't', 'payload' => '', 'last_activity' => time()]);
    }

    private function execute(AccountDeletionRequest $request, ?User $admin = null): AccountDeletionRequest
    {
        return app(AccountDeletionService::class)->execute($request, $admin ?? $this->admin());
    }

    public function test_execution_anonymises_the_member_and_completes_the_request(): void
    {
        Notification::fake();
        $member = $this->member(['remember_token' => 'old-remember']);
        $oldHash = $member->password;
        $request = $this->requestFor($member);

        $result = $this->execute($request);

        $member->refresh();
        $this->assertSame('Deleted Member', $member->name);
        $this->assertSame('deleted-'.$member->id.'@deleted.invalid', $member->email);
        $this->assertFalse($member->is_active);
        $this->assertNull($member->email_verified_at);
        $this->assertNotSame($oldHash, $member->password);
        $this->assertFalse(Hash::check('password', $member->password));
        $this->assertNotSame('old-remember', $member->remember_token);
        $this->assertSame(Status::Completed, $result->status);
        $this->assertNotNull($result->fresh()->executed_at);
        $this->assertNotNull(User::find($member->id), 'The users row must stay.');
    }

    public function test_the_anonymised_member_cannot_sign_in(): void
    {
        $member = $this->member();
        $this->execute($this->requestFor($member));

        foreach (['real.person@example.com', 'deleted-'.$member->id.'@deleted.invalid'] as $email) {
            $this->post(route('member.login.store'), ['email' => $email, 'password' => 'password'])->assertSessionHasErrors();
            $this->assertGuest();
        }
    }

    public function test_sessions_tokens_and_reset_tokens_are_revoked_for_this_member_only(): void
    {
        $member = $this->member();
        $other = $this->member(['email' => 'other@example.com']);
        $this->addSession('mine-1', $member->id);
        $this->addSession('mine-2', $member->id);
        $this->addSession('theirs', $other->id);
        DB::table('password_reset_tokens')->insert([
            ['email' => 'real.person@example.com', 'token' => 'x', 'created_at' => now()],
            ['email' => 'other@example.com', 'token' => 'y', 'created_at' => now()],
        ]);
        $member->forceFill(['pending_email' => 'next@example.com', 'pending_email_token' => str_repeat('a', 64), 'pending_email_expires_at' => now()->addHour()])->save();

        $this->execute($this->requestFor($member));

        $this->assertSame(0, DB::table('sessions')->where('user_id', $member->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('id', 'theirs')->count());
        $this->assertSame(['other@example.com'], DB::table('password_reset_tokens')->pluck('email')->all());
        $member->refresh();
        $this->assertNull($member->pending_email);
        $this->assertNull($member->pending_email_token);
        $this->assertNull($member->pending_email_expires_at);
    }

    public function test_an_existing_logged_in_session_is_ended_on_the_next_request(): void
    {
        $member = $this->member();
        $this->actingAs($member);
        $this->execute($this->requestFor($member));

        $this->actingAs($member->fresh())->get(route('dashboard'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_subscription_history_and_its_relationship_are_preserved(): void
    {
        $this->seed(SubscriptionPackageSeeder::class);
        $member = $this->member();
        $package = SubscriptionPackage::firstOrFail();
        $subs = Subscription::factory()->for($member)->count(2)->sequence(['status' => 'expired'], ['status' => 'active'])->create(['package_id' => $package->id, 'admin_note' => 'paid']);
        $log = SubscriptionNotificationLog::create(['subscription_id' => $subs[1]->id, 'notification_type' => 'expired', 'expiry_date' => now(), 'sent_at' => now()]);
        $before = Subscription::where('user_id', $member->id)->orderBy('id')->get(['id', 'user_id', 'package_id', 'status', 'starts_at', 'expires_at', 'admin_note'])->toArray();

        $this->execute($this->requestFor($member));

        $after = Subscription::where('user_id', $member->id)->orderBy('id')->get(['id', 'user_id', 'package_id', 'status', 'starts_at', 'expires_at', 'admin_note'])->toArray();
        $this->assertSame($before, $after);
        $this->assertSame($member->id, $subs[0]->fresh()->user->id);
        $this->assertNotNull(SubscriptionNotificationLog::find($log->id));
    }

    public function test_the_original_email_is_not_retained_anywhere_in_the_database(): void
    {
        $member = $this->member();
        $request = $this->requestFor($member);
        $this->execute($request);

        foreach (['users', 'account_deletion_requests', 'sessions', 'password_reset_tokens', 'subscriptions'] as $table) {
            $this->assertStringNotContainsString('real.person@example.com', json_encode(DB::table($table)->get()), $table);
            $this->assertStringNotContainsString('Real Person', json_encode(DB::table($table)->get()), $table);
        }
    }

    public function test_the_completion_email_goes_to_the_original_address_after_commit(): void
    {
        Notification::fake();
        $member = $this->member();

        $this->execute($this->requestFor($member));

        Notification::assertSentOnDemand(AccountDeletionCompletedNotification::class, function ($n, $channels, AnonymousNotifiable $to) {
            $text = implode(' ', $n->toMail($to)->introLines);

            return $to->routes['mail'] === 'real.person@example.com' && $n->toMail($to)->greeting === 'Hello Real Person,' && ! str_contains($text, 'real.person@example.com');
        });
        $this->assertSame('Deleted Member', $member->fresh()->name);
    }

    public function test_a_mail_failure_does_not_undo_the_execution(): void
    {
        $member = $this->member();
        $request = $this->requestFor($member);
        $this->failMail(message: 'smtp down');

        $result = $this->execute($request);

        $this->assertSame(Status::Completed, $result->fresh()->status);
        $this->assertSame('Deleted Member', $member->fresh()->name);
    }

    public function test_only_approved_requests_can_be_executed(): void
    {
        foreach ([Status::Pending, Status::Rejected, Status::Cancelled, Status::Completed] as $status) {
            $member = $this->member(['email' => $status->value.'@example.com']);
            $request = $this->requestFor($member, $status);

            try {
                $this->execute($request);
                $this->fail("{$status->value} must not execute");
            } catch (ValidationException) {
                $this->assertSame($status, $request->fresh()->status);
                $this->assertSame('Real Person', $member->fresh()->name);
                $this->assertTrue($member->fresh()->is_active);
            }
        }
    }

    public function test_execution_cannot_be_repeated(): void
    {
        Notification::fake();
        $member = $this->member();
        $request = $this->requestFor($member);
        $admin = $this->admin();

        $first = $this->execute($request, $admin);
        $executedAt = $first->fresh()->executed_at;
        $stale = AccountDeletionRequest::find($request->id)->setRawAttributes(array_merge($request->getAttributes(), ['status' => 'approved']), true);

        try {
            $this->execute($stale, $admin);
            $this->fail('Second execution must be refused.');
        } catch (ValidationException) {
        }

        $this->assertEquals($executedAt, $request->fresh()->executed_at);
        Notification::assertSentOnDemandTimes(AccountDeletionCompletedNotification::class, 1);
    }

    public function test_a_failure_rolls_everything_back(): void
    {
        $member = $this->member();
        $this->addSession('s1', $member->id);
        DB::table('password_reset_tokens')->insert(['email' => 'real.person@example.com', 'token' => 'x', 'created_at' => now()]);
        $request = $this->requestFor($member);
        $oldHash = $member->password;
        Notification::fake();

        // The request row is updated last; failing there must undo the user, session and token changes.
        AccountDeletionRequest::updating(fn () => throw new RuntimeException('boom'));

        try {
            $this->execute($request);
            $this->fail('Expected failure.');
        } catch (RuntimeException) {
        }

        $member->refresh();
        $this->assertSame('Real Person', $member->name);
        $this->assertSame('real.person@example.com', $member->email);
        $this->assertSame($oldHash, $member->password);
        $this->assertTrue($member->is_active);
        $this->assertSame(1, DB::table('sessions')->where('id', 's1')->count());
        $this->assertSame(1, DB::table('password_reset_tokens')->count());
        $this->assertSame(Status::Approved, $request->fresh()->status);
        $this->assertNull($request->fresh()->executed_at);
        Notification::assertNothingSent();
    }

    public function test_only_administrators_can_execute_and_administrators_cannot_be_anonymised(): void
    {
        $service = app(AccountDeletionService::class);
        $member = $this->member();
        $request = $this->requestFor($member);

        try {
            $service->execute($request, $this->member(['email' => 'nosy@example.com']));
            $this->fail('Non-admin must be refused.');
        } catch (AuthorizationException) {
            $this->assertSame(Status::Approved, $request->fresh()->status);
        }

        $targetAdmin = $this->admin();
        $adminRequest = $this->requestFor($targetAdmin);
        $this->expectException(ValidationException::class);
        $service->execute($adminRequest, $this->admin());
    }

    public function test_each_anonymised_member_gets_a_unique_placeholder_email(): void
    {
        $a = $this->member(['email' => 'a@example.com']);
        $b = $this->member(['email' => 'b@example.com']);

        $this->execute($this->requestFor($a));
        $this->execute($this->requestFor($b));

        $this->assertNotSame($a->fresh()->email, $b->fresh()->email);
    }

    // ---------- HTTP ----------

    public function test_the_execute_route_is_admin_only(): void
    {
        $member = $this->member();
        $request = $this->requestFor($member);

        $this->post(route('admin.account-deletions.execute', $request))->assertRedirect(route('login'));
        $this->actingAs($member)->post(route('admin.account-deletions.execute', $request))->assertForbidden();
        $this->actingAs($this->member(['email' => 'x@example.com']))->post(route('admin.account-deletions.execute', $request))->assertForbidden();

        $this->assertSame(Status::Approved, $request->fresh()->status);
        $this->assertSame('Real Person', $member->fresh()->name);
    }

    #[DataProvider('unexecutableStatuses')]
    public function test_the_execute_route_refuses_requests_that_are_not_approved(Status $status): void
    {
        $member = $this->member();
        $request = $this->requestFor($member, $status);

        $this->actingAs($this->admin())->post(route('admin.account-deletions.execute', $request))->assertSessionHasErrors('request');

        $this->assertSame($status, $request->fresh()->status);
        $this->assertSame('Real Person', $member->fresh()->name);
    }

    /** @return array<string, array{0: Status}> */
    public static function unexecutableStatuses(): array
    {
        return ['pending' => [Status::Pending], 'rejected' => [Status::Rejected], 'completed' => [Status::Completed]];
    }

    public function test_full_flow_request_approve_execute_through_the_ui(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $member = $this->member();

        $this->actingAs($member)->post(route('account.deletion.store'), ['current_password' => 'password', 'confirm' => '1']);
        $request = AccountDeletionRequest::sole();

        $this->actingAs($admin)->post(route('admin.account-deletions.approve', $request));
        $this->assertSame('Real Person', $member->fresh()->name, 'Approval must not anonymise.');

        $this->actingAs($admin)->get(route('admin.account-deletions.show', $request))->assertSee('Execute deletion');
        $this->actingAs($admin)->post(route('admin.account-deletions.execute', $request))->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.account-deletions.show', $request))->assertSee('Completed')->assertSee('Executed')->assertDontSee('Execute deletion');

        $this->assertSame(Status::Completed, $request->fresh()->status);
        $this->assertSame('Deleted Member', $member->fresh()->name);
    }
}
