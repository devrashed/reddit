<x-layouts.admin title="Import Community JSON">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'JSON Import'],
    ]" />

    <x-page-header
        title="Import Community JSON"
        subtitle="Paste a complete community listing JSON response to store posts for an existing community."
    />

    @if ($subreddits->isEmpty())
        <div class="alert alert-warning admin-alert d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <div>
                <strong>No communities are available.</strong>
                Add a community before importing Community JSON.
                @can('subreddits.manage')
                    <a href="{{ route('admin.subreddits.create') }}" class="alert-link">Add a community</a>
                @endcan
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Manual import</h2>
                        <small>Select the destination community and paste the JSON response</small>
                    </div>
                </div>

                <div class="card-body">
                    @can('imports.run')
                    <form method="POST"
                          action="{{ route('admin.reddit-import.store') }}"
                          id="redditImportForm"
                          data-reddit-import-form
                          novalidate>
                        @csrf

                        <div class="mb-4">
                            <label for="subreddit_id" class="form-label fw-semibold">
                                Community <span class="text-danger">*</span>
                            </label>
                            <select id="subreddit_id"
                                    name="subreddit_id"
                                    class="form-select @error('subreddit_id') is-invalid @enderror"
                                    @disabled($subreddits->isEmpty())
                                    required>
                                <option value="">Select a community</option>
                                @foreach ($subreddits as $subreddit)
                                    <option value="{{ $subreddit->id }}" @selected((string) old('subreddit_id') === (string) $subreddit->id)>
                                        r/{{ $subreddit->name }}{{ $subreddit->display_name !== $subreddit->name ? ' — '.$subreddit->display_name : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('subreddit_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Posts will be stored under the selected community.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="redditJson" class="form-label fw-semibold">
                                Community JSON <span class="text-danger">*</span>
                            </label>
                            <textarea id="redditJson"
                                      name="json"
                                      rows="18"
                                      class="form-control font-monospace import-json-input @error('json') is-invalid @enderror"
                                      placeholder='{"kind":"Listing","data":{"children":[...]}}'
                                      spellcheck="false"
                                      @disabled($subreddits->isEmpty())
                                      required></textarea>
                            @error('json')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text d-flex flex-wrap justify-content-between gap-2">
                                <span>Paste the complete listing response, including <code>data.children</code>. No URL is required.</span>
                                <span data-import-count>0 characters</span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit"
                                    class="btn btn-primary"
                                    data-import-submit
                                    @disabled($subreddits->isEmpty())>
                                <i class="bi bi-upload me-1" aria-hidden="true"></i>
                                Import JSON
                            </button>
                            <button type="button"
                                    class="btn btn-light"
                                    id="clearImportJson"
                                    @disabled($subreddits->isEmpty())>
                                Clear
                            </button>
                        </div>
                    </form>
                    @else
                        <div class="alert alert-light border mb-0">
                            <div class="d-flex gap-2">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <div class="small">
                                    You have view-only access to imports. An administrator with the
                                    <strong>imports.run</strong> permission can start an import.
                                </div>
                            </div>
                        </div>
                    @endcan
                </div>
            </div>

            <div id="importResult" class="card mt-4 {{ session()->has('import_summary') ? '' : 'd-none' }}">
                <div class="card-body" id="importResultBody">
                    @if (session()->has('import_summary'))
                        @include('admin.reddit-import._summary', ['summary' => session('import_summary')])
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-heading">
                    <h2>Before you import</h2>
                </div>
                <div class="card-body">
                    <ul class="small text-muted mb-0 ps-3">
                        <li class="mb-2">Use the complete community listing response with a <code>data.children</code> array.</li>
                        <li class="mb-2">Only post entries (<code>kind: "t3"</code>) are imported.</li>
                        <li class="mb-2">Duplicate posts are detected by community post ID, skipped, and never re-inserted.</li>
                        <li class="mb-2">Qualification runs automatically after import using the configured score and comment thresholds.</li>
                        <li>Only community posts are imported from this page.</li>
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-heading">
                    <h2>Import result</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-0">
                        After submission, a summary shows received, new, updated, qualified, and ignored items.
                        Each import is also recorded under Collection Logs with type <strong>Manual import</strong>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
