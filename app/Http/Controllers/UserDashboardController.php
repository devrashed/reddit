<?php

namespace App\Http\Controllers;

use App\Enums\PostQualificationStatus;
use App\Services\Reddit\RedditPostQueryService;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        SubscriptionAccessService $access,
        RedditPostQueryService $posts
    ): View|RedirectResponse {
        if ($request->user()->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }

        $snapshot = $access->for($request->user());

        return view('member.dashboard', [
            'user' => $request->user(),
            'access' => $snapshot,
            'opportunities' => $snapshot->hasAccess
                ? $posts->paginate(
                    ['qualification_status' => PostQualificationStatus::Qualified->value],
                    RedditPostQueryService::SORT_NEWEST
                )
                : null,
        ]);
    }
}
