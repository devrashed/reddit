<?php

namespace Tests\Feature;

use App\Enums\AccountDeletionRequestStatus;
use App\Enums\MemberDataExportStatus as Status;
use App\Models\AccountDeletionRequest;
use App\Models\MemberDataExport;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Notifications\MemberDataExportFailedNotification;
use App\Notifications\MemberDataExportReadyNotification;
use App\Services\Account\AccountDeletionService;
use App\Services\Account\MemberDataExportBuilder;
use App\Services\Account\MemberDataExportService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class MemberDataExportTest extends TestCase
{
    use FakesFailingMail, InteractsWithAdmins, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(SubscriptionPackageSeeder::class);
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['name' => 'Real Person', 'email' => 'real.person@example.com']);
    }

    private function admin(): User
    {
        return $this->adminUser();
    }

    private function requestExport(User $member, string $password = 'password')
    {
        return $this->actingAs($member)->post(route('account.export.store'), ['current_password' => $password]);
    }

    private function completedExport(User $member): MemberDataExport
    {
        Notification::fake();

        return app(MemberDataExportService::class)->request($member);
    }

    /** @return array<string, mixed> */
    private function exportData(MemberDataExport $export): array
    {
        return json_decode(Storage::disk('local')->get($export->refresh()->file_path), true, 512, JSON_THROW_ON_ERROR);
    }

    // ---------- Request ----------

    public function test_guests_cannot_request_or_download(): void
    {
        $export = $this->completedExport($this->member());

        $this->get(route('account.export.show'))->assertRedirect(route('login'));
        $this->post(route('account.export.store'), ['current_password' => 'password'])->assertRedirect(route('login'));
        $this->get(route('account.export.download', $export))->assertRedirect(route('login'));
    }

    public function test_a_member_can_request_an_export_for_themselves_only(): void
    {
        Notification::fake();
        $member = $this->member();
        $other = $this->member(['email' => 'other@example.com']);

        $this->actingAs($member)->post(route('account.export.store'), ['current_password' => 'password', 'user_id' => $other->id, 'status' => 'completed', 'file_path' => 'x'])
            ->assertRedirect(route('account.export.show'))->assertSessionHas('success');

        $export = MemberDataExport::sole();
        $this->assertSame($member->id, $export->user_id);
        $this->assertSame(Status::Completed, $export->status);
        $this->assertSame(0, MemberDataExport::where('user_id', $other->id)->count());
        $this->assertNotSame('x', $export->file_path);
    }

    public function test_the_current_password_is_required(): void
    {
        $member = $this->member();

        $this->requestExport($member, 'wrong')->assertSessionHasErrors('current_password');
        $this->actingAs($member)->post(route('account.export.store'), [])->assertSessionHasErrors('current_password');

        $this->assertSame(0, MemberDataExport::count());
    }

    public function test_administrators_cannot_export(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('account.export.show'))->assertRedirect(route('admin.dashboard'));
        $this->requestExport($admin)->assertForbidden();
        $this->assertSame(0, MemberDataExport::count());
    }

    public function test_requests_are_rate_limited(): void
    {
        Notification::fake();
        $member = $this->member();

        $this->requestExport($member, 'wrong');
        $this->requestExport($member, 'wrong');
        $this->requestExport($member, 'wrong');
        $this->requestExport($member)->assertStatus(429);
    }

    public function test_a_second_export_is_refused_while_one_is_available_or_in_progress(): void
    {
        $member = $this->member();
        $this->completedExport($member);

        $this->requestExport($member)->assertSessionHasErrors('current_password');
        $this->assertSame(1, MemberDataExport::count());

        MemberDataExport::query()->update(['status' => Status::Processing]);
        $this->requestExport($member)->assertSessionHasErrors('current_password');
        $this->assertSame(1, MemberDataExport::count());

        MemberDataExport::query()->update(['status' => Status::Expired]);
        $this->requestExport($member)->assertSessionHasNoErrors();
        $this->assertSame(2, MemberDataExport::count());
    }

    public function test_inactive_members_cannot_request_exports(): void
    {
        $member = $this->member(['is_active' => false]);

        $this->requestExport($member)->assertRedirect();   // signed out by the active-account middleware
        $this->assertSame(0, MemberDataExport::count());

        $this->expectException(ValidationException::class);
        app(MemberDataExportService::class)->request($member);
    }

    public function test_members_with_pending_or_approved_deletion_requests_can_still_export(): void
    {
        Notification::fake();
        $member = $this->member();
        AccountDeletionRequest::create(['user_id' => $member->id, 'status' => AccountDeletionRequestStatus::Approved]);

        $this->requestExport($member)->assertSessionHas('success');
        $this->assertSame(Status::Completed, MemberDataExport::sole()->status);
    }

    // ---------- JSON ----------

    public function test_the_json_contains_the_expected_own_data_in_a_versioned_structure(): void
    {
        $member = $this->member(['email_verified_at' => null, 'pending_email' => 'next@example.com']);
        $package = SubscriptionPackage::firstOrFail();
        Subscription::factory()->for($member)->create(['package_id' => $package->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => null, 'admin_note' => 'INTERNAL NOTE']);
        $reviewer = $this->admin();
        AccountDeletionRequest::create(['user_id' => $member->id, 'status' => AccountDeletionRequestStatus::Rejected, 'rejection_reason' => 'Settle first', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()]);

        $data = $this->exportData($this->completedExport($member));

        $this->assertSame(['export', 'account', 'subscriptions', 'account_deletion_requests'], array_keys($data));
        $this->assertSame(['format' => 'json', 'version' => '1.0', 'generated_at' => $data['export']['generated_at'], 'member_id' => $member->id], $data['export']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $data['export']['generated_at']);

        $this->assertSame('Real Person', $data['account']['name']);
        $this->assertSame('real.person@example.com', $data['account']['email']);
        $this->assertSame('next@example.com', $data['account']['pending_email']);
        $this->assertNull($data['account']['email_verified_at']);
        $this->assertTrue($data['account']['is_active']);

        $this->assertCount(1, $data['subscriptions']);
        $this->assertSame('active', $data['subscriptions'][0]['status']);
        $this->assertSame($package->name, $data['subscriptions'][0]['package']['name']);
        $this->assertNull($data['subscriptions'][0]['expires_at']);
        $this->assertNotNull($data['subscriptions'][0]['starts_at']);

        $this->assertSame('rejected', $data['account_deletion_requests'][0]['status']);
        $this->assertSame('Settle first', $data['account_deletion_requests'][0]['rejection_reason']);
    }

    public function test_secrets_and_internal_fields_are_never_exported(): void
    {
        $member = $this->member(['remember_token' => 'REMEMBER-SECRET']);
        $member->forceFill(['pending_email' => 'n@example.com', 'pending_email_token' => str_repeat('t', 64), 'pending_email_expires_at' => now()->addHour()])->save();
        $admin = $this->admin();
        Subscription::factory()->for($member)->create(['package_id' => SubscriptionPackage::firstOrFail()->id, 'admin_note' => 'INTERNAL NOTE', 'activated_by' => $admin->id]);
        AccountDeletionRequest::create(['user_id' => $member->id, 'status' => AccountDeletionRequestStatus::Rejected, 'rejection_reason' => 'r', 'reviewed_by' => $admin->id]);
        DB::table('sessions')->insert(['id' => 'sess-id-123', 'user_id' => $member->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'UA-STRING', 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => $member->email, 'token' => 'RESET-TOKEN', 'created_at' => now()]);

        $export = $this->completedExport($member);
        $raw = Storage::disk('local')->get($export->refresh()->file_path);

        foreach ([$member->fresh()->password, 'REMEMBER-SECRET', str_repeat('t', 64), 'INTERNAL NOTE', '203.0.113.9', 'UA-STRING', 'sess-id-123', 'RESET-TOKEN', $admin->email, 'activated_by', 'reviewed_by', 'usertype', 'remember_token', 'password'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $raw, $forbidden);
        }
    }

    public function test_other_members_data_is_excluded(): void
    {
        $member = $this->member();
        $other = $this->member(['name' => 'Someone Else', 'email' => 'someone.else@example.com']);
        Subscription::factory()->for($other)->create(['package_id' => SubscriptionPackage::firstOrFail()->id]);
        AccountDeletionRequest::create(['user_id' => $other->id, 'status' => AccountDeletionRequestStatus::Pending]);

        $export = $this->completedExport($member);
        $raw = Storage::disk('local')->get($export->refresh()->file_path);
        $data = json_decode($raw, true);

        $this->assertStringNotContainsString('Someone Else', $raw);
        $this->assertStringNotContainsString('someone.else@example.com', $raw);
        $this->assertSame([], $data['subscriptions']);
        $this->assertSame([], $data['account_deletion_requests']);
    }

    // ---------- Download and file security ----------

    public function test_a_member_can_download_their_own_export_with_safe_headers(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);

        $response = $this->actingAs($member)->get(route('account.export.download', $export));

        $response->assertOk();
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('real.person', $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('real.person@example.com', json_decode($response->streamedContent(), true)['account']['email']);
    }

    public function test_a_member_cannot_download_another_members_export(): void
    {
        $owner = $this->member();
        $export = $this->completedExport($owner);
        $attacker = $this->member(['email' => 'attacker@example.com']);

        $this->actingAs($attacker)->get(route('account.export.download', $export))->assertNotFound();
        $this->actingAs($this->admin())->get(route('account.export.download', $export))->assertForbidden();
        $this->actingAs($attacker)->get(route('account.export.show'))->assertDontSee(Storage::disk('local')->path($export->refresh()->file_path));
    }

    public function test_incomplete_expired_and_missing_exports_cannot_be_downloaded(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        $path = $export->refresh()->file_path;

        $export->forceFill(['status' => Status::Processing])->save();
        $this->actingAs($member)->get(route('account.export.download', $export))->assertRedirect(route('account.export.show'));

        $export->forceFill(['status' => Status::Completed, 'expires_at' => now()->subMinute()])->save();
        $this->actingAs($member)->get(route('account.export.download', $export))->assertRedirect(route('account.export.show'))->assertSessionHas('danger');
        $this->assertSame(Status::Expired, $export->fresh()->status);

        $export->forceFill(['status' => Status::Completed, 'expires_at' => now()->addHour()])->save();
        Storage::disk('local')->delete($path);
        $this->actingAs($member)->get(route('account.export.download', $export))->assertRedirect(route('account.export.show'));
    }

    public function test_path_traversal_and_foreign_paths_are_refused(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        Storage::disk('local')->put('secret.txt', 'top secret');

        foreach (['../../.env', 'member-exports/../secret.txt', 'secret.txt', 'member-exports/short.json', '/etc/passwd'] as $bad) {
            $export->forceFill(['status' => Status::Completed, 'file_path' => $bad, 'expires_at' => now()->addHour()])->save();

            $response = $this->actingAs($member)->get(route('account.export.download', $export));

            $response->assertRedirect(route('account.export.show'));
        }
    }

    public function test_export_files_are_private_and_unguessable(): void
    {
        $export = $this->completedExport($this->member());
        $path = $export->refresh()->file_path;

        $this->assertMatchesRegularExpression('#^member-exports/[A-Za-z0-9]{48}\.json$#', $path);
        $this->assertStringNotContainsString('real', $path);
        $this->assertSame('local', config('privacy.export_disk'));
        $this->assertStringContainsString('private', str_replace('\\', '/', config('filesystems.disks.local.root')));
        $this->assertFalse(Storage::disk('public')->exists($path));
        $this->get('/storage/'.$path)->assertForbidden();   // Laravel's local-disk route only serves signed URLs, and the app never creates one
        $this->get('/'.$path)->assertNotFound();
        $this->assertArrayNotHasKey('file_path', $export->toArray());
    }

    // ---------- Processing ----------

    public function test_generation_sets_a_configurable_expiry(): void
    {
        config(['privacy.export_expiry_hours' => 6]);
        $export = $this->completedExport($this->member());

        $this->assertEqualsWithDelta(now()->addHours(6)->timestamp, $export->expires_at->timestamp, 5);
        $this->assertNotNull($export->completed_at);
    }

    public function test_a_generation_failure_leaves_no_file_and_is_not_completed(): void
    {
        Notification::fake();
        $member = $this->member();
        $this->app->bind(MemberDataExportBuilder::class, fn () => new class extends MemberDataExportBuilder
        {
            public function build(User $user): array
            {
                throw new RuntimeException('secret details '.$user->email);
            }
        });

        $export = app(MemberDataExportService::class)->request($member);

        $this->assertSame(Status::Failed, $export->status);
        $this->assertSame('generation_failed', $export->failure_reason);
        $this->assertNull($export->file_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Notification::assertSentTo($member, MemberDataExportFailedNotification::class);
        $this->assertStringNotContainsString('secret details', (string) $export->failure_reason);
    }

    public function test_a_write_failure_is_handled_without_completing(): void
    {
        $member = $this->member();
        $disk = \Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->andReturn(false);
        $disk->shouldReceive('exists')->andReturn(false);
        Storage::shouldReceive('disk')->andReturn($disk);
        Notification::fake();

        $export = app(MemberDataExportService::class)->request($member);

        $this->assertSame(Status::Failed, $export->status);
        $this->assertNull($export->file_path);
    }

    public function test_a_claimed_export_is_not_processed_twice(): void
    {
        $member = $this->member();
        $export = MemberDataExport::create(['user_id' => $member->id, 'status' => Status::Pending]);
        $stale = MemberDataExport::find($export->id);
        Notification::fake();

        $service = app(MemberDataExportService::class);
        $service->process($export);
        $service->process($stale);   // stale "pending" copy: must be a no-op

        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertSame(Status::Completed, $export->fresh()->status);
        Notification::assertSentToTimes($member, MemberDataExportReadyNotification::class, 1);
    }

    public function test_an_export_invalidated_while_generating_never_completes_and_leaves_no_file(): void
    {
        Notification::fake();
        $member = $this->member();
        $this->app->bind(MemberDataExportBuilder::class, fn () => new class extends MemberDataExportBuilder
        {
            public function build(User $user): array
            {
                // Simulates anonymisation committing in another process while the file is being generated.
                DB::table('users')->where('id', $user->id)->update(['is_active' => 0]);
                MemberDataExport::query()->where('user_id', $user->id)->update(['status' => 'failed', 'failure_reason' => 'account_anonymised']);

                return parent::build($user);
            }
        });

        $export = app(MemberDataExportService::class)->request($member);

        $this->assertSame(Status::Failed, $export->fresh()->status);
        $this->assertNull($export->fresh()->file_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Notification::assertNothingSent();
    }

    public function test_cleanup_expires_late_exports_deletes_files_and_fails_stale_ones(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        $path = $export->refresh()->file_path;
        $stale = MemberDataExport::create(['user_id' => $this->member(['email' => 's@example.com'])->id, 'status' => Status::Processing]);
        $fresh = MemberDataExport::create(['user_id' => $this->member(['email' => 'f@example.com'])->id, 'status' => Status::Processing]);

        $this->travel(config('privacy.export_expiry_hours') * 60 + 31)->minutes();
        $fresh->forceFill(['updated_at' => now()])->save();

        $this->artisan('member-exports:cleanup')->expectsOutputToContain('1 export(s) expired, 1 file(s) deleted, 1 stale')->assertSuccessful();

        $this->assertSame(Status::Expired, $export->fresh()->status);
        $this->assertNull($export->fresh()->file_path);
        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertSame(Status::Failed, $stale->fresh()->status);
        $this->assertSame('stale', $stale->fresh()->failure_reason);
        $this->assertSame(Status::Processing, $fresh->fresh()->status);
    }

    public function test_cleanup_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('member-exports:cleanup')->assertSuccessful();
    }

    // ---------- Notifications ----------

    public function test_the_ready_email_has_no_contents_and_no_direct_download_link(): void
    {
        Notification::fake();
        $member = $this->member();

        $export = app(MemberDataExportService::class)->request($member);

        Notification::assertSentTo($member, MemberDataExportReadyNotification::class, function ($n) use ($member, $export) {
            $mail = $n->toMail($member);
            $text = implode(' ', $mail->introLines).' '.$mail->actionUrl;

            return $mail->actionUrl === route('account.export.show')
                && ! str_contains($text, '/download')
                && ! str_contains($text, $export->file_path)
                && $mail->attachments === [] && $mail->rawAttachments === [];
        });
    }

    public function test_a_mail_failure_does_not_corrupt_the_export(): void
    {
        $member = $this->member();
        $this->failMail(message: 'smtp down');

        $export = app(MemberDataExportService::class)->request($member);

        $this->assertSame(Status::Completed, $export->fresh()->status);
        $this->assertTrue(Storage::disk('local')->exists($export->fresh()->file_path));
    }

    // ---------- Phase 4 integration ----------

    private function approvedDeletion(User $member): AccountDeletionRequest
    {
        return AccountDeletionRequest::create(['user_id' => $member->id, 'status' => AccountDeletionRequestStatus::Approved]);
    }

    public function test_anonymisation_invalidates_completed_exports_and_deletes_their_files(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        $path = $export->refresh()->file_path;
        $pending = MemberDataExport::create(['user_id' => $member->id, 'status' => Status::Pending]);

        app(AccountDeletionService::class)->execute($this->approvedDeletion($member), $this->admin());

        $this->assertSame(Status::Expired, $export->fresh()->status);
        $this->assertNull($export->fresh()->file_path);
        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertSame(Status::Failed, $pending->fresh()->status);
        $this->assertSame('account_anonymised', $pending->fresh()->failure_reason);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_an_anonymised_account_cannot_reach_old_exports_or_request_new_ones(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        app(AccountDeletionService::class)->execute($this->approvedDeletion($member), $this->admin());

        $this->actingAs($member->fresh())->get(route('account.export.download', $export))->assertRedirect();
        $this->assertGuest();
        $this->requestExport($member->fresh())->assertRedirect();
        $this->assertSame(1, MemberDataExport::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_failed_anonymisation_leaves_exports_untouched(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        $path = $export->refresh()->file_path;
        $request = $this->approvedDeletion($member);
        AccountDeletionRequest::updating(fn () => throw new RuntimeException('boom'));

        try {
            app(AccountDeletionService::class)->execute($request, $this->admin());
            $this->fail('Expected failure');
        } catch (RuntimeException) {
        }

        $this->assertSame(Status::Completed, $export->fresh()->status);
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertSame('Real Person', $member->fresh()->name);
    }

    public function test_leftover_files_of_invalidated_exports_are_removed_by_cleanup(): void
    {
        $member = $this->member();
        $export = $this->completedExport($member);
        $path = $export->refresh()->file_path;
        // Simulate a crash after the commit but before the file was deleted.
        DB::transaction(fn () => app(MemberDataExportService::class)->invalidateForMember($member->id));

        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->artisan('member-exports:cleanup')->assertSuccessful();

        $this->assertFalse(Storage::disk('local')->exists($path));
    }
}
