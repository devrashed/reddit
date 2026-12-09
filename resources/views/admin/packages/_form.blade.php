@php
    $package = $package ?? null;
    $billingLocked = $billingLocked ?? false;
    $isEdit = $package !== null;
    $billingType = old('billing_type', $package?->billing_type?->value ?? \App\Enums\SubscriptionBillingType::Monthly->value);
    $durationDays = old('duration_days', $package?->duration_days ?? 30);
    $features = old('features', $package?->features ?? []);
    $features = is_array($features) ? array_values($features) : [];

    if ($features === []) {
        $features = [''];
    }

    $featureCount = count(array_filter($features, fn ($feature) => trim((string) $feature) !== ''));
    $isFeatured = old('is_featured', $package?->is_featured ?? false);
    $isActive = old('is_active', $package?->is_active ?? true);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('admin.packages.update', $package) : route('admin.packages.store') }}"
      data-package-form
      novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-heading">
                    <div>
                        <h2>Package details</h2>
                        <small>Pricing and billing information shown to members.</small>
                    </div>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">
                            Package name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name', $package?->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               maxlength="255"
                               placeholder="Starter"
                               data-package-name
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="slug" class="form-label fw-semibold">
                            Slug <span class="text-danger">{{ $isEdit ? '' : '*' }}</span>
                        </label>
                        @if ($isEdit)
                            <input type="text"
                                   id="slug"
                                   value="{{ $package->slug }}"
                                   class="form-control"
                                   disabled>
                            <div class="form-text">Slug cannot be changed after the package is created.</div>
                        @else
                            <input type="text"
                                   id="slug"
                                   name="slug"
                                   value="{{ old('slug') }}"
                                   class="form-control @error('slug') is-invalid @enderror"
                                   maxlength="255"
                                   placeholder="starter"
                                   data-package-slug>
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Lowercase letters, numbers, and hyphens. Generated from the name when left blank.
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">
                            Description <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea id="description"
                                  name="description"
                                  rows="4"
                                  maxlength="2000"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Short description shown on the pricing page.">{{ old('description', $package?->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="price" class="form-label fw-semibold">
                                Price <span class="text-danger">*</span>
                            </label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">$</span>
                                <input type="number"
                                       id="price"
                                       name="price"
                                       value="{{ old('price', $package?->price) }}"
                                       class="form-control @error('price') is-invalid @enderror"
                                       min="0"
                                       max="999999.99"
                                       step="0.01"
                                       placeholder="29.00"
                                       required>
                                @error('price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Prices are stored in USD.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="billing_type" class="form-label fw-semibold">
                                Billing type <span class="text-danger">*</span>
                            </label>
                            <select id="billing_type"
                                    name="billing_type"
                                    class="form-select @error('billing_type') is-invalid @enderror"
                                    data-billing-type
                                    @disabled($billingLocked)
                                    required>
                                @foreach (\App\Enums\SubscriptionBillingType::cases() as $billing)
                                    <option value="{{ $billing->value }}" @selected($billingType === $billing->value)>
                                        {{ $billing->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($billingLocked)
                                <input type="hidden" name="billing_type" value="{{ $billingType }}">
                            @endif
                            @error('billing_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-3 {{ $billingType === \App\Enums\SubscriptionBillingType::OneTime->value ? 'd-none' : '' }}"
                         data-duration-wrapper>
                        <label for="duration_days" class="form-label fw-semibold">
                            Duration (days) <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               id="duration_days"
                               name="duration_days"
                               value="{{ $durationDays }}"
                               class="form-control @error('duration_days') is-invalid @enderror"
                               min="1"
                               step="1"
                               placeholder="30"
                               @disabled($billingLocked)
                               @if ($billingType === \App\Enums\SubscriptionBillingType::Monthly->value) required @endif>
                        @if ($billingLocked)
                            <input type="hidden" name="duration_days" value="{{ $durationDays }}">
                        @endif
                        @error('duration_days')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Monthly packages expire after this many days. The existing convention is 30 days.
                        </div>
                    </div>

                    @if ($billingLocked)
                        <div class="alert alert-warning small mt-3 mb-0" role="alert">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            Billing type and duration are locked because this package has pending or active
                            subscriptions. Existing subscription records are not changed by this form.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Features</h2>
                        <small>Displayed on the pricing and account package cards.</small>
                    </div>
                    <small><span data-feature-count>{{ $featureCount }}</span> / 20</small>
                </div>

                <div class="card-body">
                    <div data-features-container>
                        @foreach ($features as $index => $feature)
                            <div class="package-feature-row mb-2" data-feature-row>
                                <div class="d-flex gap-2 align-items-start">
                                    <span class="small text-muted pt-2" data-feature-index>{{ $index + 1 }}</span>

                                    <div class="flex-grow-1">
                                        <input type="text"
                                               name="features[]"
                                               value="{{ $feature }}"
                                               class="form-control @error('features.'.$index) is-invalid @enderror"
                                               maxlength="255"
                                               placeholder="Feature description"
                                               data-feature-input>
                                        @error('features.'.$index)
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="btn-group btn-group-sm" role="group" aria-label="Feature actions">
                                        <button type="button"
                                                class="btn btn-outline-secondary"
                                                data-feature-up
                                                aria-label="Move feature up"
                                                @disabled($loop->first)>
                                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline-secondary"
                                                data-feature-down
                                                aria-label="Move feature down"
                                                @disabled($loop->last)>
                                            <i class="bi bi-arrow-down" aria-hidden="true"></i>
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline-danger"
                                                data-feature-remove
                                                aria-label="Remove feature">
                                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-add-feature>
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Add feature
                    </button>

                    @error('features')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                    @error('features.*')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror

                    <div class="form-text mt-3">
                        Features are optional. Up to 20 features, each up to 255 characters. Blank entries
                        and exact duplicates are removed when saved.
                    </div>

                    <template data-feature-template>
                        <div class="package-feature-row mb-2" data-feature-row>
                            <div class="d-flex gap-2 align-items-start">
                                <span class="small text-muted pt-2" data-feature-index></span>
                                <div class="flex-grow-1">
                                    <input type="text"
                                           name="features[]"
                                           class="form-control"
                                           maxlength="255"
                                           placeholder="Feature description"
                                           data-feature-input>
                                </div>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Feature actions">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-feature-up
                                            aria-label="Move feature up">
                                        <i class="bi bi-arrow-up" aria-hidden="true"></i>
                                    </button>
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-feature-down
                                            aria-label="Move feature down">
                                        <i class="bi bi-arrow-down" aria-hidden="true"></i>
                                    </button>
                                    <button type="button"
                                            class="btn btn-outline-danger"
                                            data-feature-remove
                                            aria-label="Remove feature">
                                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-heading">
                    <h2>Visibility &amp; ordering</h2>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <label for="badge" class="form-label fw-semibold">Badge <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text"
                               id="badge"
                               name="badge"
                               value="{{ old('badge', $package?->badge) }}"
                               class="form-control @error('badge') is-invalid @enderror"
                               maxlength="100"
                               placeholder="Best value">
                        @error('badge')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_featured" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="is_featured"
                               name="is_featured"
                               value="1"
                               @checked((bool) $isFeatured)>
                        <label class="form-check-label fw-semibold" for="is_featured">Featured package</label>
                        <div class="form-text">Featured styling is shown on package cards.</div>
                    </div>

                    <div class="mb-3">
                        <label for="sort_order" class="form-label fw-semibold">Sort order</label>
                        <input type="number"
                               id="sort_order"
                               name="sort_order"
                               value="{{ old('sort_order', $package?->sort_order ?? 0) }}"
                               class="form-control @error('sort_order') is-invalid @enderror"
                               min="0"
                               step="1"
                               required>
                        @error('sort_order')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Lower numbers appear first.</div>
                    </div>

                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="is_active"
                               name="is_active"
                               value="1"
                               @checked((bool) $isActive)>
                        <label class="form-check-label fw-semibold" for="is_active">Active for new selection</label>
                        <div class="form-text">
                            Inactive packages are hidden from new package selection. Existing subscriptions
                            remain valid.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <p class="small text-muted mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Packages are deactivated instead of deleted so existing subscription history remains
                        intact.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <button type="submit" class="btn btn-primary" data-submit-once>
            <i class="bi bi-check2 me-1" aria-hidden="true"></i>
            {{ $isEdit ? 'Save changes' : 'Create package' }}
        </button>
        <a href="{{ route('admin.packages.index') }}" class="btn btn-light">Cancel</a>
    </div>
</form>

@push('scripts')
    <script src="{{ asset('js/admin-packages.js') }}"></script>
@endpush
