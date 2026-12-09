<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionBillingType;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubscriptionPackageRequest;
use App\Http\Requests\Admin\SubscriptionPackageStatusRequest;
use App\Models\SubscriptionPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionPackageController extends Controller
{
    public function index(): View
    {
        return view('admin.packages.index', [
            'packages' => SubscriptionPackage::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create');
    }

    public function store(SubscriptionPackageRequest $request): RedirectResponse
    {
        SubscriptionPackage::query()->create($this->normalize($request->validated()));

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Package created successfully.');
    }

    public function edit(SubscriptionPackage $package): View
    {
        return view('admin.packages.edit', [
            'package' => $package,
            'billingLocked' => $this->hasOpenSubscriptions($package),
        ]);
    }

    public function update(
        SubscriptionPackageRequest $request,
        SubscriptionPackage $package
    ): RedirectResponse {
        $data = $this->normalize($request->validated());

        DB::transaction(function () use ($package, $data): void {
            $locked = SubscriptionPackage::query()
                ->lockForUpdate()
                ->findOrFail($package->getKey());

            if ($this->hasOpenSubscriptions($locked)) {
                $billingChanged = $locked->billing_type
                    !== SubscriptionBillingType::from($data['billing_type']);
                $durationChanged = $locked->duration_days !== $data['duration_days'];

                if ($billingChanged || $durationChanged) {
                    throw ValidationException::withMessages([
                        'billing_type' => 'Billing type and duration cannot be changed while pending or active subscriptions exist.',
                        'duration_days' => 'Billing type and duration cannot be changed while pending or active subscriptions exist.',
                    ]);
                }
            }

            $locked->update($data);
        });

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Package updated successfully.');
    }

    public function updateStatus(
        SubscriptionPackageStatusRequest $request,
        SubscriptionPackage $package
    ): RedirectResponse {
        $isActive = $request->boolean('is_active');

        if ((bool) $package->is_active === $isActive) {
            return back()->with(
                'warning',
                $isActive ? 'This package is already active.' : 'This package is already inactive.'
            );
        }

        $package->update(['is_active' => $isActive]);

        return back()->with(
            'success',
            $isActive ? 'Package activated successfully.' : 'Package deactivated successfully.'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $data['duration_days'] = $data['billing_type'] === SubscriptionBillingType::OneTime->value
            ? null
            : (int) $data['duration_days'];
        $data['features'] = array_values($data['features'] ?? []);
        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function hasOpenSubscriptions(SubscriptionPackage $package): bool
    {
        return $package->subscriptions()
            ->whereIn('status', [SubscriptionStatus::Pending->value, SubscriptionStatus::Active->value])
            ->exists();
    }
}
