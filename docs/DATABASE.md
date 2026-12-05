# Database Setup

Create the database:

```sql
CREATE DATABASE reddit_ideas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run migrations and seed the initial administrator and subscription packages:

```bash
php artisan migrate --seed
```

## Main tables

- `users` — authentication and administrator accounts
- `subscription_packages` — DB-driven Starter and Lifetime packages; prices, billing type, duration,
  features, active state, and display order
- `subscriptions` — member subscription requests and access history; status, package, start/expiry,
  activation timestamps, activating administrator, and admin note. Foreign keys reference `users` and
  `subscription_packages`; composite indexes support user/status and status/expiry filtering.
- `subreddits` — tracked communities
- `reddit_posts` — imported Reddit posts, engagement, raw data, qualification state
- `ai_analyses` — versioned AI reports
- `pain_points` — AI-generated pain points
- `business_ideas` — AI-generated product ideas
- `collection_logs` — historical import and legacy collection logs
- `settings` — qualification and AI settings
- `cache`, `jobs`, `failed_jobs` — Laravel infrastructure

`reddit_comments` and legacy comment columns remain in existing databases for compatibility. Comment
collection is removed and these records are not used by the current application.
