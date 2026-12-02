# Reddit Post Import and Qualification

## Current workflow

Reddit posts are imported manually through **Admin → JSON Import**.

1. Select an existing subreddit.
2. Paste a complete Reddit listing JSON response containing `data.children`.
3. Click **Import JSON**.

The importer validates JSON, structure, subreddit existence, and size; skips invalid/duplicate posts;
bulk inserts new posts inside a database transaction; and records an import Collection Log.

## Post fields

Imported posts are stored in `reddit_posts` with title, self-text, author, score, original comment
count, upvote ratio, permalink, post URL, Reddit timestamps, and raw post data.

Duplicate posts are skipped by unique `reddit_id`.

## Qualification

A post qualifies only when it meets both configured thresholds:

- score / upvotes
- original Reddit comment count

Defaults are `5/5`, configurable under **Admin → Settings → Post qualification**.

Pending posts can be rechecked locally:

```bash
php artisan reddit:recheck-pending-posts
php artisan reddit:recheck-pending-posts --subreddit=1
```

This never contacts Reddit.

## Legacy comments

Comment collection has been removed. Existing `reddit_comments` records and historical collection logs
remain in the database for compatibility but are not read or written by the current workflow.
