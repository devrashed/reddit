@php
    $providerName = old('provider', $providerValues['provider']);
    $apiType = old('api_type', $providerValues['api_type']);
    $providerBaseUrl = old('base_url', $providerValues['base_url']);
    $modelIds = old('model_ids', $providerValues['model']);
    $aiTimeout = old('deepseek_timeout', $aiValues[\App\Services\Ai\AiSettings::KEY_TIMEOUT]);
    $aiCommentsLimit = old('ai_comments_limit', $aiValues[\App\Services\Ai\AiSettings::KEY_COMMENTS_LIMIT]);
    $aiContentLimit = old('ai_content_limit', $aiValues[\App\Services\Ai\AiSettings::KEY_CONTENT_LIMIT]);
    $minUpvotes = old('qualification_min_upvotes', $qualificationValues[\App\Services\Reddit\PostQualificationSettings::KEY_MIN_UPVOTES]);
    $minComments = old('qualification_min_comments', $qualificationValues[\App\Services\Reddit\PostQualificationSettings::KEY_MIN_COMMENTS]);
    $commentsAutoEnabled = (string) old('comments_auto_enabled', $commentsValues[\App\Services\Reddit\CommentCollectionSettings::KEY_AUTO_ENABLED] ? '1' : '0');
    $commentsInterval = (string) old('comments_check_interval_minutes', $commentsValues[\App\Services\Reddit\CommentCollectionSettings::KEY_INTERVAL_MINUTES]);
    $commentsWait = (string) old('comments_wait_minutes', $commentsValues[\App\Services\Reddit\CommentCollectionSettings::KEY_WAIT_MINUTES]);
    $intervalOptions = \App\Services\Reddit\CommentCollectionSettings::INTERVAL_OPTIONS;
    $waitOptions = \App\Services\Reddit\CommentCollectionSettings::WAIT_OPTIONS;
@endphp

<x-layouts.admin title="Settings">
    <x-breadcrumb :items="[['label' => 'Overview', 'url' => route('admin.dashboard')], ['label' => 'Settings']]" />

    <x-page-header
        title="Settings"
        subtitle="Configure post qualification, Reddit comments collection, and the manual AI analysis provider."
    />

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-heading">
                        <div>
                            <h2>Post qualification</h2>
                            <small>Thresholds applied to imported and stored Reddit posts</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="qualification_min_upvotes" class="form-label fw-semibold">
                                    Minimum Upvotes
                                </label>
                                <input type="number"
                                       id="qualification_min_upvotes"
                                       name="qualification_min_upvotes"
                                       min="0"
                                       step="1"
                                       value="{{ $minUpvotes }}"
                                       class="form-control @error('qualification_min_upvotes') is-invalid @enderror"
                                       required>
                                @error('qualification_min_upvotes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">A post must reach this score to qualify.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="qualification_min_comments" class="form-label fw-semibold">
                                    Minimum Comments
                                </label>
                                <input type="number"
                                       id="qualification_min_comments"
                                       name="qualification_min_comments"
                                       min="0"
                                       step="1"
                                       value="{{ $minComments }}"
                                       class="form-control @error('qualification_min_comments') is-invalid @enderror"
                                       required>
                                @error('qualification_min_comments')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">A post must reach this comment count to qualify.</div>
                            </div>
                        </div>

                        <div class="alert alert-light border mt-3 mb-0">
                            <div class="d-flex gap-2">
                                <i class="bi bi-sliders" aria-hidden="true"></i>
                                <div class="small">
                                    Both thresholds must be met. Values must be non-negative integers. Pending posts are
                                    re-evaluated using these values on the next import or pending recheck.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-heading">
                        <div>
                            <h2>Reddit Comments Collection</h2>
                            <small>Automatic scheduler dispatch, check interval, and waiting time</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="comments_auto_enabled" class="form-label fw-semibold">
                                    Enable Automatic Comments Collection
                                </label>
                                <select id="comments_auto_enabled"
                                        name="comments_auto_enabled"
                                        class="form-select @error('comments_auto_enabled') is-invalid @enderror"
                                        required>
                                    <option value="1" @selected($commentsAutoEnabled === '1')>Enabled</option>
                                    <option value="0" @selected($commentsAutoEnabled === '0')>Disabled</option>
                                </select>
                                @error('comments_auto_enabled')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Disabling this never disables manual collection buttons.</div>
                            </div>

                            <div class="col-md-4">
                                <label for="comments_check_interval_minutes" class="form-label fw-semibold">
                                    Scheduler Check Interval
                                </label>
                                <select id="comments_check_interval_minutes"
                                        name="comments_check_interval_minutes"
                                        class="form-select @error('comments_check_interval_minutes') is-invalid @enderror"
                                        required>
                                    @foreach ($intervalOptions as $minutes => $label)
                                        <option value="{{ $minutes }}" @selected($commentsInterval === (string) $minutes)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('comments_check_interval_minutes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">How often eligible posts are dispatched automatically.</div>
                            </div>

                            <div class="col-md-4">
                                <label for="comments_wait_minutes" class="form-label fw-semibold">
                                    Comments Collection Waiting Time
                                </label>
                                <select id="comments_wait_minutes"
                                        name="comments_wait_minutes"
                                        class="form-select @error('comments_wait_minutes') is-invalid @enderror"
                                        required>
                                    @foreach ($waitOptions as $minutes => $label)
                                        <option value="{{ $minutes }}" @selected($commentsWait === (string) $minutes)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('comments_wait_minutes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Wait after import before automatic collection starts.</div>
                            </div>
                        </div>

                        <div class="alert alert-light border mt-3 mb-0">
                            <div class="d-flex gap-2">
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                <div class="small">
                                    The Laravel scheduler checks automatically every minute, but dispatches jobs only
                                    at the selected interval. Manual Collect/Retry/Recollect actions remain independent
                                    and work even when automatic collection is disabled.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-heading">
                        <div>
                            <h2>AI provider</h2>
                            <small>OpenAI-compatible Chat Completions provider, including DeepSeek</small>
                        </div>
                        <span class="badge rounded-pill {{ $apiKeyConfigured ? 'badge-soft-success' : 'badge-soft-warning' }}">
                            API key {{ $apiKeyConfigured ? 'configured' : 'not configured' }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="provider" class="form-label fw-semibold">Provider</label>
                                <select id="provider"
                                        name="provider"
                                        class="form-select @error('provider') is-invalid @enderror">
                                    <option value="openai_compatible" @selected($providerName === 'openai_compatible')>OpenAI Compatible</option>
                                </select>
                                @error('provider')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="api_type" class="form-label fw-semibold">API type</label>
                                <select id="api_type"
                                        name="api_type"
                                        class="form-select @error('api_type') is-invalid @enderror">
                                    <option value="chat_completions" @selected($apiType === 'chat_completions')>Chat Completions API</option>
                                </select>
                                @error('api_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="base_url" class="form-label fw-semibold">Base URL</label>
                                <input type="url"
                                       id="base_url"
                                       name="base_url"
                                       value="{{ $providerBaseUrl }}"
                                       class="form-control @error('base_url') is-invalid @enderror"
                                       placeholder="https://api.deepseek.com">
                                @error('base_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    DeepSeek: <code>https://api.deepseek.com</code>. OpenAI-compatible gateway ব্যবহার করলে
                                    তার base URL দিন, যেমন <code>https://api.river.ai/v1</code>.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="api_key" class="form-label fw-semibold">API key</label>
                                <div class="input-group has-validation">
                                    <input type="password"
                                           id="api_key"
                                           name="api_key"
                                           value=""
                                           class="form-control @error('api_key') is-invalid @enderror"
                                           placeholder="{{ $apiKeyConfigured ? 'Leave blank to keep the current API key' : 'Enter your API Key' }}"
                                           autocomplete="new-password">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-toggle-password
                                            data-target="#api_key"
                                            aria-label="Show API key">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                    @error('api_key')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                @if ($apiKeyConfigured)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary mt-2"
                                            data-reveal-ai-key
                                            data-url="{{ route('admin.settings.reveal-api-key') }}">
                                        <i class="bi bi-key me-1" aria-hidden="true"></i>
                                        Show saved key
                                    </button>
                                @endif
                                <div class="form-text">
                                    Leave blank to keep the current saved key. If no encrypted key is saved, the server
                                    environment fallback is used.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="model_ids" class="form-label fw-semibold">Model IDs</label>
                                <input type="text"
                                       id="model_ids"
                                       name="model_ids"
                                       value="{{ $modelIds }}"
                                       class="form-control @error('model_ids') is-invalid @enderror"
                                       placeholder="deepseek-chat"
                                       maxlength="150">
                                @error('model_ids')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    DeepSeek: <code>deepseek-chat</code> / <code>deepseek-reasoner</code>; gateway হলে
                                    gateway-এর model ID দিন।
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border mt-4 mb-0">
                            <div class="d-flex gap-2">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                <div class="small">
                                    The API key is encrypted at rest in a dedicated provider table. It is never sent to
                                    JavaScript or rendered in HTML. Changing <code>APP_KEY</code> makes the saved key
                                    unreadable, so re-enter it after key rotation.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-heading">
                        <div>
                            <h2>AI analysis limits</h2>
                            <small>Timeout and prompt-size controls for manual analysis</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="deepseek_timeout" class="form-label fw-semibold">AI request timeout</label>
                                <div class="input-group">
                                    <input type="number"
                                           id="deepseek_timeout"
                                           name="deepseek_timeout"
                                           min="10"
                                           max="180"
                                           value="{{ $aiTimeout }}"
                                           class="form-control @error('deepseek_timeout') is-invalid @enderror">
                                    <span class="input-group-text">seconds</span>
                                    @error('deepseek_timeout')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="ai_comments_limit" class="form-label fw-semibold">Saved comments sent to AI</label>
                                <input type="number"
                                       id="ai_comments_limit"
                                       name="ai_comments_limit"
                                       min="0"
                                       max="100"
                                       value="{{ $aiCommentsLimit }}"
                                       class="form-control @error('ai_comments_limit') is-invalid @enderror">
                                @error('ai_comments_limit')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Highest-scoring saved comments only.</div>
                            </div>

                            <div class="col-md-4">
                                <label for="ai_content_limit" class="form-label fw-semibold">AI evidence character limit</label>
                                <input type="number"
                                       id="ai_content_limit"
                                       name="ai_content_limit"
                                       min="2000"
                                       max="60000"
                                       step="500"
                                       value="{{ $aiContentLimit }}"
                                       class="form-control @error('ai_content_limit') is-invalid @enderror">
                                @error('ai_content_limit')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Bounds prompt size and token usage.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary" data-submit-once>
                        <i class="bi bi-check2 me-1" aria-hidden="true"></i> Save settings
                    </button>
                    <a href="{{ route('admin.collection-logs.index') }}" class="btn btn-light">
                        View collection logs
                    </a>
                </div>
            </div>
        </div>
    </form>
</x-layouts.admin>
