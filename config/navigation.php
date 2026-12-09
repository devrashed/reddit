<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin Sidebar Navigation
    |--------------------------------------------------------------------------
    |
    | Each section contains the menu items rendered by the admin sidebar.
    | The "active" key is passed to the route matcher to highlight the
    | current page.
    |
    */

    'sidebar' => [
        [
            'label' => null,
            'items' => [
                [
                    'label' => 'Overview',
                    'route' => 'admin.dashboard',
                    'permission' => 'dashboard.view',
                    'icon' => 'bi-speedometer2',
                    'active' => 'admin.dashboard',
                ],
            ],
        ],
        [
            'label' => 'Discovery',
            'items' => [
                [
                    'label' => 'Community Posts',
                    'route' => 'admin.reddit-posts.index',
                    'permission' => 'posts.view',
                    'icon' => 'bi-file-earmark-text',
                    'active' => 'admin.reddit-posts.*',
                ],
                [
                    'label' => 'Pain Points',
                    'route' => 'admin.pain-points.index',
                    'permission' => 'pain_points.view',
                    'icon' => 'bi-bandaid',
                    'active' => 'admin.pain-points.*',
                ],
                [
                    'label' => 'Business Ideas',
                    'route' => 'admin.business-ideas.index',
                    'permission' => 'business_ideas.view',
                    'icon' => 'bi-lightbulb',
                    'active' => 'admin.business-ideas.*',
                ],
                [
                    'label' => 'Communities',
                    'route' => 'admin.subreddits.index',
                    'permission' => 'subreddits.view',
                    'icon' => 'bi-collection',
                    'active' => 'admin.subreddits.*',
                ],
                [
                    'label' => 'JSON Import',
                    'route' => 'admin.reddit-import.index',
                    'permission' => 'imports.view',
                    'icon' => 'bi-filetype-json',
                    'active' => 'admin.reddit-import.*',
                ],
            ],
        ],
        [
            'label' => 'Intelligence',
            'items' => [
                [
                    'label' => 'AI Analysis',
                    'route' => 'admin.ai-analysis.index',
                    'permission' => 'ai_analysis.view',
                    'icon' => 'bi-cpu',
                    'active' => 'admin.ai-analysis.*',
                ],
                [
                    'label' => 'Collection Logs',
                    'route' => 'admin.collection-logs.index',
                    'permission' => 'collection_logs.view',
                    'icon' => 'bi-clock-history',
                    'active' => 'admin.collection-logs.*',
                ],
            ],
        ],
        [
            'label' => 'Subscription Management',
            'items' => [
                [
                    'label' => 'Users',
                    'route' => 'admin.users.index',
                    'permission' => 'users.view',
                    'icon' => 'bi-people',
                    'active' => 'admin.users.*',
                ],
                [
                    'label' => 'Packages',
                    'route' => 'admin.packages.index',
                    'permission' => 'packages.view',
                    'icon' => 'bi-box-seam',
                    'active' => 'admin.packages.*',
                ],
                [
                    'label' => 'Subscriptions',
                    'route' => 'admin.subscriptions.index',
                    'permission' => 'subscriptions.view',
                    'icon' => 'bi-credit-card-2-front',
                    'active' => 'admin.subscriptions.*',
                ],
                [
                    'label' => 'Deletion Requests',
                    'route' => 'admin.account-deletions.index',
                    'permission' => 'account_deletions.view',
                    'icon' => 'bi-person-x',
                    'active' => 'admin.account-deletions.*',
                ],
            ],
        ],
        [
            'label' => 'Access Control',
            'items' => [
                [
                    'label' => 'Administrators',
                    'route' => 'admin.administrators.index',
                    'permission' => 'admins.manage',
                    'icon' => 'bi-person-badge',
                    'active' => 'admin.administrators.*',
                ],
                [
                    'label' => 'Roles',
                    'route' => 'admin.roles.index',
                    'permission' => 'roles.view',
                    'icon' => 'bi-shield-lock',
                    'active' => 'admin.roles.*',
                ],
            ],
        ],
        [
            'label' => 'System',
            'items' => [
                [
                    'label' => 'Settings',
                    'route' => 'admin.settings.index',
                    'permission' => 'settings.view',
                    'icon' => 'bi-gear',
                    'active' => 'admin.settings.*',
                ],
            ],
        ],
    ],

];
