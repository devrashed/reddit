# Database Setup

Create the database:

```sql
CREATE DATABASE reddit_ideas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run migrations:

```bash
php artisan migrate
```

## Main tables

- `users` — admin authentication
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
