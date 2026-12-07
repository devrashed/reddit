<?php

namespace App\Http\Controllers;

use App\Enums\AiAnalysisStatus;
use App\Enums\PostQualificationStatus;
use App\Models\RedditPost;
use App\Services\Subscriptions\SubscriptionAccess;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberOpportunityController extends Controller
{
    public function __invoke(
        Request $request,
        RedditPost $redditPost,
        SubscriptionAccessService $accessService
    ): View {
        abort_unless(
            $redditPost->qualification_status === PostQualificationStatus::Qualified,
            404
        );

        $access = $request->attributes->get('subscriptionAccess');

        if (! $access instanceof SubscriptionAccess) {
            $access = $accessService->for($request->user());
        }

        $redditPost->load('subreddit:id,name,display_name');

        return view('member.opportunity-show', [
            'user' => $request->user(),
            'access' => $access,
            'post' => $redditPost,
            'analysis' => $redditPost->aiAnalyses()
                ->with(['businessIdea', 'painPoint'])
                ->where('analysis_status', AiAnalysisStatus::Completed->value)
                ->latest('version')
                ->first(),
        ]);
    }
}
