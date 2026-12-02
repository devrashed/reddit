<?php

namespace Tests\Feature;

use App\Models\AiProviderConfig;
use App\Models\User;
use App\Services\Ai\AiProviderSettings;
use App\Services\Ai\AiSettings;
use App\Services\Reddit\CommentCollectionSettings;
use App\Services\Reddit\PostQualificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_administrators_can_view_application_settings(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Post qualification')
            ->assertSee('Minimum Upvotes')
            ->assertSee('Minimum Comments')
            ->assertSee('Reddit Comments Collection')
            ->assertSee('Enable Automatic Comments Collection')
            ->assertSee('Scheduler Check Interval')
            ->assertSee('Comments Collection Waiting Time')
            ->assertSee('AI provider')
            ->assertDontSee('Collection schedule')
            ->assertSee('Provider')
            ->assertSee('OpenAI Compatible')
            ->assertSee('API type')
            ->assertSee('Chat Completions API')
            ->assertSee('Base URL')
            ->assertSee('API key')
            ->assertSee('Model IDs')
            ->assertSee('AI analysis limits');
    }

    public function test_administrators_can_update_ai_provider_settings(): void
    {
        config()->set('deepseek.api_key', null);
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'base_url' => 'https://api.river.ai/v1',
                'api_key' => 'provider-secret-key',
                'model_ids' => 'deepseek-ai/DeepSeek-V4.1-Flash',
                'deepseek_timeout' => 90,
                'ai_comments_limit' => 25,
                'ai_content_limit' => 18000,
                'qualification_min_upvotes' => 10,
                'qualification_min_comments' => 15,
                'comments_auto_enabled' => 0,
                'comments_check_interval_minutes' => 60,
                'comments_wait_minutes' => 1440,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $aiSettings = app(AiSettings::class);
        $this->assertSame(90, $aiSettings->timeout());
        $this->assertSame(25, $aiSettings->commentsLimit());
        $this->assertSame(18000, $aiSettings->contentLimit());

        $qualification = app(PostQualificationSettings::class);
        $this->assertSame(10, $qualification->minUpvotes());
        $this->assertSame(15, $qualification->minComments());

        $freshQualification = new PostQualificationSettings;
        $this->assertSame(10, $freshQualification->minUpvotes());
        $this->assertSame(15, $freshQualification->minComments());

        $commentSettings = app(CommentCollectionSettings::class);
        $this->assertFalse($commentSettings->enabled());
        $this->assertSame(60, $commentSettings->intervalMinutes());
        $this->assertSame(1440, $commentSettings->waitMinutes());

        $freshCommentSettings = new CommentCollectionSettings;
        $this->assertFalse($freshCommentSettings->enabled());
        $this->assertSame(60, $freshCommentSettings->intervalMinutes());
        $this->assertSame(1440, $freshCommentSettings->waitMinutes());

        $this->assertDatabaseHas('settings', [
            'group' => CommentCollectionSettings::GROUP,
            'key' => CommentCollectionSettings::KEY_AUTO_ENABLED,
            'value' => '0',
            'type' => 'boolean',
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => CommentCollectionSettings::GROUP,
            'key' => CommentCollectionSettings::KEY_INTERVAL_MINUTES,
            'value' => '60',
            'type' => 'integer',
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => CommentCollectionSettings::GROUP,
            'key' => CommentCollectionSettings::KEY_WAIT_MINUTES,
            'value' => '1440',
            'type' => 'integer',
        ]);

        $this->assertDatabaseHas('settings', [
            'group' => PostQualificationSettings::GROUP,
            'key' => PostQualificationSettings::KEY_MIN_UPVOTES,
            'value' => '10',
            'type' => 'integer',
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => PostQualificationSettings::GROUP,
            'key' => PostQualificationSettings::KEY_MIN_COMMENTS,
            'value' => '15',
            'type' => 'integer',
        ]);

        $provider = app(AiProviderSettings::class);
        $this->assertSame('openai_compatible', $provider->provider());
        $this->assertSame('chat_completions', $provider->apiType());
        $this->assertSame('https://api.river.ai/v1', $provider->baseUrl());
        $this->assertSame('deepseek-ai/DeepSeek-V4.1-Flash', $provider->model());
        $this->assertSame('provider-secret-key', $provider->apiKey());

        $config = AiProviderConfig::query()->sole();
        $this->assertSame('provider-secret-key', $config->api_key);

        $rawKey = DB::table('ai_provider_configs')->where('id', $config->id)->value('api_key');
        $this->assertNotSame('provider-secret-key', $rawKey);
        $this->assertStringNotContainsString('provider-secret-key', (string) $rawKey);
    }

    public function test_default_comment_collection_settings_are_seeded_in_the_database(): void
    {
        $settings = new CommentCollectionSettings;

        $this->assertTrue($settings->enabled());
        $this->assertSame(10, $settings->intervalMinutes());
        $this->assertSame(60, $settings->waitMinutes());
        $this->assertDatabaseHas('settings', [
            'group' => CommentCollectionSettings::GROUP,
            'key' => CommentCollectionSettings::KEY_AUTO_ENABLED,
            'value' => '1',
            'type' => 'boolean',
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => CommentCollectionSettings::GROUP,
            'key' => CommentCollectionSettings::KEY_INTERVAL_MINUTES,
            'value' => '10',
            'type' => 'integer',
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => CommentCollectionSettings::GROUP,
            'key' => CommentCollectionSettings::KEY_WAIT_MINUTES,
            'value' => '60',
            'type' => 'integer',
        ]);
    }

    public function test_comment_collection_cron_expression_matches_saved_interval(): void
    {
        $expected = [
            1 => '* * * * *',
            5 => '*/5 * * * *',
            10 => '*/10 * * * *',
            15 => '*/15 * * * *',
            30 => '*/30 * * * *',
            60 => '0 * * * *',
            120 => '0 */2 * * *',
            360 => '0 */6 * * *',
        ];

        foreach ($expected as $minutes => $cron) {
            app(CommentCollectionSettings::class)->save([
                'comments_auto_enabled' => 1,
                'comments_check_interval_minutes' => $minutes,
                'comments_wait_minutes' => 60,
            ]);

            $this->assertSame($cron, (new CommentCollectionSettings)->cronExpression());
        }
    }

    public function test_invalid_comment_collection_settings_are_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'comments_auto_enabled' => 2,
                'comments_check_interval_minutes' => 7,
                'comments_wait_minutes' => 5,
            ]))
            ->assertSessionHasErrors([
                'comments_auto_enabled',
                'comments_check_interval_minutes',
                'comments_wait_minutes',
            ]);

        $this->assertDatabaseHas('settings', [
            'key' => CommentCollectionSettings::KEY_AUTO_ENABLED,
            'value' => '1',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => CommentCollectionSettings::KEY_INTERVAL_MINUTES,
            'value' => '10',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => CommentCollectionSettings::KEY_WAIT_MINUTES,
            'value' => '60',
        ]);
    }

    public function test_default_qualification_settings_are_seeded_in_the_database(): void
    {
        $settings = new PostQualificationSettings;

        $this->assertSame(5, $settings->minUpvotes());
        $this->assertSame(5, $settings->minComments());
        $this->assertDatabaseHas('settings', [
            'group' => PostQualificationSettings::GROUP,
            'key' => PostQualificationSettings::KEY_MIN_UPVOTES,
            'value' => '5',
            'type' => 'integer',
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => PostQualificationSettings::GROUP,
            'key' => PostQualificationSettings::KEY_MIN_COMMENTS,
            'value' => '5',
            'type' => 'integer',
        ]);
    }

    public function test_qualification_thresholds_must_be_non_negative_integers(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => -1,
                'qualification_min_comments' => '5.5',
            ]))
            ->assertSessionHasErrors([
                'qualification_min_upvotes',
                'qualification_min_comments',
            ]);

        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_UPVOTES,
            'value' => '5',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_COMMENTS,
            'value' => '5',
        ]);
    }

    public function test_dashboard_reflects_saved_qualification_thresholds(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => 42,
                'qualification_min_comments' => 17,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('score >= 42', false)
            ->assertSee('comments >= 17', false);
    }

    public function test_blank_api_key_keeps_the_existing_encrypted_key(): void
    {
        config()->set('deepseek.api_key', null);
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'base_url' => 'https://api.river.ai/v1',
                'api_key' => 'first-provider-key',
                'model_ids' => 'deepseek-ai/DeepSeek-V4.1-Flash',
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'base_url' => 'https://api.river.ai/v1',
                'api_key' => '',
                'model_ids' => 'deepseek-ai/DeepSeek-V4.1-Flash',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('first-provider-key', AiProviderConfig::query()->sole()->api_key);
    }

    public function test_non_admin_users_cannot_view_or_update_application_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();

        $this->actingAs($user)
            ->put(route('admin.settings.update'), $this->basePayload())
            ->assertForbidden();

        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_UPVOTES,
            'value' => '5',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_COMMENTS,
            'value' => '5',
        ]);
        $this->assertDatabaseMissing('settings', ['group' => 'ai']);
        $this->assertDatabaseCount('ai_provider_configs', 0);
    }

    public function test_guests_are_redirected_from_settings(): void
    {
        $this->get(route('admin.settings.index'))->assertRedirect('/login');

        $this->put(route('admin.settings.update'), $this->basePayload())
            ->assertRedirect('/login');
    }

    public function test_empty_and_missing_qualification_values_are_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => '',
                'qualification_min_comments' => '',
            ]))
            ->assertSessionHasErrors([
                'qualification_min_upvotes',
                'qualification_min_comments',
            ]);

        $missingPayload = $this->basePayload();
        unset($missingPayload['qualification_min_upvotes'], $missingPayload['qualification_min_comments']);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $missingPayload)
            ->assertSessionHasErrors([
                'qualification_min_upvotes',
                'qualification_min_comments',
            ]);

        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_UPVOTES,
            'value' => '5',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_COMMENTS,
            'value' => '5',
        ]);
    }

    public function test_settings_success_and_error_notifications_are_displayed(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->followingRedirects()
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => 12,
                'qualification_min_comments' => 18,
            ]))
            ->assertOk()
            ->assertSee('Application settings saved.');

        $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->followingRedirects()
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => -1,
                'qualification_min_comments' => -2,
            ]))
            ->assertOk()
            ->assertSee('Please review the highlighted fields.')
            ->assertSee('Minimum upvotes must be zero or greater.')
            ->assertSee('Minimum comments must be zero or greater.');
    }

    public function test_saving_settings_repeatedly_does_not_create_duplicate_records(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => 10,
                'qualification_min_comments' => 15,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => 20,
                'qualification_min_comments' => 25,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('settings')
            ->whereIn('key', [
                PostQualificationSettings::KEY_MIN_UPVOTES,
                PostQualificationSettings::KEY_MIN_COMMENTS,
            ])
            ->count());

        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_UPVOTES,
            'value' => '20',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => PostQualificationSettings::KEY_MIN_COMMENTS,
            'value' => '25',
        ]);
    }

    public function test_saved_settings_are_loaded_by_a_fresh_service_instance(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => 33,
                'qualification_min_comments' => 44,
            ]))
            ->assertSessionHasNoErrors();

        $fresh = new PostQualificationSettings;

        $this->assertSame(33, $fresh->minUpvotes());
        $this->assertSame(44, $fresh->minComments());
    }

    public function test_changing_qualification_settings_does_not_trigger_ai_analysis(): void
    {
        Http::fake();

        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'qualification_min_upvotes' => 10,
                'qualification_min_comments' => 20,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    public function test_admin_can_reveal_the_saved_ai_api_key_on_explicit_request(): void
    {
        config()->set('deepseek.api_key', null);
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->basePayload([
                'api_key' => 'revealable-provider-key',
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->postJson(route('admin.settings.reveal-api-key'))
            ->assertOk()
            ->assertJsonPath('api_key', 'revealable-provider-key')
            ->assertHeader('Cache-Control');
    }

    public function test_non_admins_cannot_reveal_the_ai_api_key(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('admin.settings.reveal-api-key'))
            ->assertForbidden();
    }

    public function test_reveal_api_key_returns_404_when_no_key_is_configured(): void
    {
        config()->set('deepseek.api_key', null);
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->postJson(route('admin.settings.reveal-api-key'))
            ->assertNotFound()
            ->assertJsonPath('message', 'No API key is configured.');
    }

    public function test_ai_api_key_is_never_stored_in_plain_settings_or_rendered(): void
    {
        config()->set('deepseek.api_key', 'super-secret-test-key');
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('API key configured')
            ->assertDontSee('super-secret-test-key');

        $this->assertDatabaseMissing('settings', ['key' => 'deepseek.api_key']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'provider' => 'openai_compatible',
            'api_type' => 'chat_completions',
            'base_url' => 'https://api.deepseek.com',
            'api_key' => '',
            'model_ids' => 'deepseek-chat',
            'deepseek_timeout' => 60,
            'ai_comments_limit' => 40,
            'ai_content_limit' => 24000,
            'qualification_min_upvotes' => 5,
            'qualification_min_comments' => 5,
            'comments_auto_enabled' => 1,
            'comments_check_interval_minutes' => 10,
            'comments_wait_minutes' => 60,
        ], $overrides);
    }
}
