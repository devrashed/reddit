<?php

namespace App\Http\Controllers;

use App\Enums\MemberDataExportStatus;
use App\Http\Requests\Account\RequestDataExportRequest;
use App\Models\MemberDataExport;
use App\Services\Account\MemberDataExportService;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountExportController extends Controller
{
    public function show(Request $request, SubscriptionAccessService $access): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }

        return view('account.export', [
            'user' => $user,
            'access' => $access->for($user),
            'exports' => MemberDataExport::query()->where('user_id', $user->getKey())->latest('id')->limit(10)->get(),
            'expiryHours' => (int) config('privacy.export_expiry_hours'),
        ]);
    }

    public function store(RequestDataExportRequest $request, MemberDataExportService $service): RedirectResponse
    {
        $export = $service->request($request->user());
        $ready = $export->status === MemberDataExportStatus::Completed;

        return redirect()->route('account.export.show')->with(
            $ready ? 'success' : 'warning',
            $ready ? 'Your export is ready. Download it below.' : 'We could not create your export. Please try again later.'
        );
    }

    public function download(Request $request, MemberDataExport $export, MemberDataExportService $service): StreamedResponse|RedirectResponse
    {
        abort_if($request->user()->isAdministrator(), 403);
        // Another member's export looks like a missing one.
        abort_unless($export->user_id === $request->user()->getKey(), 404);

        $path = $service->downloadablePath($export);

        if ($path === null) {
            $service->cleanup();   // flips a just-expired export so the page tells the truth

            return redirect()->route('account.export.show')->with('danger', 'This export is no longer available. Request a new one.');
        }

        return $service->disk()->download($path, 'account-data-export.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
