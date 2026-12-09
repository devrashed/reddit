<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permission Registry
    |--------------------------------------------------------------------------
    |
    | Stable permission slugs and their display metadata. Permission records are
    | seeded from this registry so identifiers and pivot relationships remain
    | stable when seeding is repeated.
    |
    */

    'permissions' => [
        'dashboard.view' => ['name' => 'View dashboard', 'module' => 'Dashboard'],

        'posts.view' => ['name' => 'View posts', 'module' => 'Posts'],
        'posts.analyze' => ['name' => 'Analyze posts', 'module' => 'Posts'],
        'posts.delete' => ['name' => 'Delete posts', 'module' => 'Posts'],

        'pain_points.view' => ['name' => 'View pain points', 'module' => 'Pain Points'],
        'business_ideas.view' => ['name' => 'View business ideas', 'module' => 'Business Ideas'],

        'subreddits.view' => ['name' => 'View subreddits', 'module' => 'Subreddits'],
        'subreddits.manage' => ['name' => 'Manage subreddits', 'module' => 'Subreddits'],
        'subreddits.delete' => ['name' => 'Delete subreddits', 'module' => 'Subreddits'],

        'imports.view' => ['name' => 'View imports', 'module' => 'Imports'],
        'imports.run' => ['name' => 'Run imports', 'module' => 'Imports'],

        'ai_analysis.view' => ['name' => 'View AI analyses', 'module' => 'AI Analysis'],
        'collection_logs.view' => ['name' => 'View collection logs', 'module' => 'Collection Logs'],

        'users.view' => ['name' => 'View users', 'module' => 'Users'],
        'users.status' => ['name' => 'Change member account status', 'module' => 'Users'],
        'admins.manage' => ['name' => 'Manage administrator accounts', 'module' => 'Users'],

        'roles.view' => ['name' => 'View roles', 'module' => 'Roles'],
        'roles.manage' => ['name' => 'Manage roles and permissions', 'module' => 'Roles'],

        'packages.view' => ['name' => 'View packages', 'module' => 'Packages'],
        'packages.manage' => ['name' => 'Manage packages', 'module' => 'Packages'],
        'packages.status' => ['name' => 'Change package status', 'module' => 'Packages'],

        'subscriptions.view' => ['name' => 'View subscriptions', 'module' => 'Subscriptions'],
        'subscriptions.approve' => ['name' => 'Approve subscriptions', 'module' => 'Subscriptions'],
        'subscriptions.reject' => ['name' => 'Reject subscriptions', 'module' => 'Subscriptions'],
        'subscriptions.cancel' => ['name' => 'Cancel subscriptions', 'module' => 'Subscriptions'],
        'subscriptions.renew' => ['name' => 'Renew subscriptions', 'module' => 'Subscriptions'],
        'subscriptions.expire' => ['name' => 'Expire subscriptions', 'module' => 'Subscriptions'],

        'account_deletions.view' => ['name' => 'View account deletion requests', 'module' => 'Account Deletions'],
        'account_deletions.approve' => ['name' => 'Approve account deletion requests', 'module' => 'Account Deletions'],
        'account_deletions.reject' => ['name' => 'Reject account deletion requests', 'module' => 'Account Deletions'],
        'account_deletions.execute' => ['name' => 'Execute account deletion requests', 'module' => 'Account Deletions'],

        'settings.view' => ['name' => 'View settings', 'module' => 'Settings'],
        'settings.update' => ['name' => 'Update settings', 'module' => 'Settings'],
        'settings.reveal_api_key' => ['name' => 'Reveal AI API key', 'module' => 'Settings'],

        'system_status.view' => ['name' => 'View system status', 'module' => 'System'],
    ],

    /*
    |--------------------------------------------------------------------------
    | System Administrator Permissions
    |--------------------------------------------------------------------------
    |
    | System Administrators receive only these explicitly approved permissions.
    | Super Administrators receive every permission in the registry.
    |
    */

    'system_admin_permissions' => [
        'dashboard.view',
        'posts.view',
        'posts.analyze',
        'posts.delete',
        'pain_points.view',
        'business_ideas.view',
        'subreddits.view',
        'subreddits.manage',
        'subreddits.delete',
        'imports.view',
        'imports.run',
        'ai_analysis.view',
        'collection_logs.view',
        'system_status.view',
    ],

    /*
    |--------------------------------------------------------------------------
    | Protected Permissions
    |--------------------------------------------------------------------------
    |
    | Only an authenticated, active Super Administrator may grant these
    | permissions to a role or administrator. Delegated role managers must
    | never be able to create or assign a role containing them.
    |
    */

    'protected_permissions' => [
        'admins.manage',
        'roles.manage',
        'settings.reveal_api_key',
        'account_deletions.execute',
    ],

    /*
    |--------------------------------------------------------------------------
    | Protected Role Slugs
    |--------------------------------------------------------------------------
    |
    | Custom roles may not use these slugs, and these role records are always
    | read-only in the Role Management UI.
    |
    */

    'protected_role_slugs' => [
        'super-admin',
        'system-admin',
    ],

];
