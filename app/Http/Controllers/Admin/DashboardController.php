<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostQualificationStatus;
use App\Enums\SubredditStatus;
use App\Http\Controllers\Controller;
use App\Models\AiAnalysis;
use App\Models\CollectionLog;
use App\Services\Reddit\PostQualificationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin overview dashboard.
     */
    public function __invoke(PostQualificationSettings $qualificationSettings): View
    {
        $stats = DB::selectOne(
            'select
                (select count(*) from subreddits) as total_subreddits,
                (select count(*) from subreddits where status = ?) as active_subreddits,
                (select count(*) from reddit_posts) as total_posts,
                (select count(*) from reddit_posts where qualification_status = ?) as qualified_posts,
                (select count(*) from ai_analyses) as total_analyses,
                (select count(*) from pain_points) as total_pain_points,
                (select count(*) from business_ideas) as total_business_ideas,
                (select coalesce(sum(total_tokens), 0) from ai_analyses where analysis_status = ?) as deepseek_tokens',
            [
                SubredditStatus::Active->value,
                PostQualificationStatus::Qualified->value,
                'completed',
            ]
        );

        $metrics = [
            [
                'label' => 'Total Communities',
                'value' => (int) $stats->total_subreddits,
                'icon' => 'bi-collection',
                'tone' => 'primary',
                'route' => 'admin.subreddits.index',
                'permission' => 'subreddits.view',
            ],
            [
                'label' => 'Active Communities',
                'value' => (int) $stats->active_subreddits,
                'icon' => 'bi-broadcast',
                'tone' => 'success',
                'route' => 'admin.subreddits.index',
                'permission' => 'subreddits.view',
            ],
            [
                'label' => 'Total Community Posts',
                'value' => (int) $stats->total_posts,
                'icon' => 'bi-file-earmark-text',
                'tone' => 'primary',
                'route' => 'admin.reddit-posts.index',
                'permission' => 'posts.view',
            ],
            [
                'label' => 'Qualified Posts',
                'value' => (int) $stats->qualified_posts,
                'icon' => 'bi-patch-check',
                'tone' => 'success',
                'route' => 'admin.reddit-posts.index',
                'permission' => 'posts.view',
            ],
            [
                'label' => 'AI Analyses',
                'value' => (int) $stats->total_analyses,
                'icon' => 'bi-cpu',
                'tone' => 'primary',
                'route' => 'admin.ai-analysis.index',
                'permission' => 'ai_analysis.view',
            ],
            [
                'label' => 'Pain Points',
                'value' => (int) $stats->total_pain_points,
                'icon' => 'bi-bandaid',
                'tone' => 'danger',
                'route' => 'admin.pain-points.index',
                'permission' => 'pain_points.view',
            ],
            [
                'label' => 'Business Ideas',
                'value' => (int) $stats->total_business_ideas,
                'icon' => 'bi-lightbulb',
                'tone' => 'warning',
                'route' => 'admin.business-ideas.index',
                'permission' => 'business_ideas.view',
            ],
            [
                'label' => 'DeepSeek Tokens',
                'value' => (int) $stats->deepseek_tokens,
                'icon' => 'bi-activity',
                'tone' => 'info',
                'route' => 'admin.ai-analysis.index',
                'permission' => 'ai_analysis.view',
            ],
        ];

        $user = request()->user();

        $metrics = array_values(array_filter(
            $metrics,
            fn (array $metric): bool => empty($metric['permission']) || $user?->can($metric['permission'])
        ));

        $recentLogs = CollectionLog::query()
            ->with('subreddit:id,name,display_name')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentAnalyses = AiAnalysis::query()
            ->with('redditPost:id,title')
            ->latest('id')
            ->limit(5)
            ->get();

        $qualification = $qualificationSettings->all();

        return view('admin.dashboard', [
            'metrics' => $metrics,
            'recentLogs' => $recentLogs,
            'recentAnalyses' => $recentAnalyses,
            'qualification' => [
                'min_upvotes' => $qualification[PostQualificationSettings::KEY_MIN_UPVOTES],
                'min_comments' => $qualification[PostQualificationSettings::KEY_MIN_COMMENTS],
            ],
            'system' => [
                'environment' => app()->environment(),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'timezone' => config('app.timezone'),
            ],
        ]);
    }
}
