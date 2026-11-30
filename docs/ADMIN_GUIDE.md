# Admin User Guide

## Login

Use the administrator credentials configured through `ADMIN_EMAIL` and `ADMIN_PASSWORD` seeding values.

## Overview

The Overview dashboard shows subreddit, post, qualification, comment, AI, pain point, business idea, and DeepSeek token totals with archived collection history and recent AI analysis activity.

## Subreddits

Add, edit, activate, pause, search, filter, and delete communities. Deleting a subreddit also deletes its related stored posts.

## Reddit Posts

- Search title, content, or author.
- Filter subreddit, qualification, AI status, date, score, and comments.
- Sort, paginate, and refresh.
- Open a post for full content, metrics, comments, and workflow status.

## AI Analysis

- **Analyze** creates the first report and is available only when comments collection is completed.
- **Analyze partial** requires explicit confirmation before using a partial comment collection.
- **View Analysis** opens a saved report without an API call.
- **Re-analyze** requires confirmation and creates a new version; partial re-analysis also requires approval.
- Awaiting-comments, processing, and failed states are shown separately.
- The report page includes token usage, model, date, version history, and previous-version comparison.

## AI Analysis Section

Browse all saved analysis versions. Search by post title and filter by subreddit, status, or date. Completed versions link to their saved report.

## Pain Points

AI-generated pain points are linked to the source post and analysis version. Open details for root cause, severity, target audience, evidence, and related business ideas.

## Business Ideas

Open an idea for product type, target market, proposed solution, MVP features, monetization ideas, risks, evidence, and source links.

## Comments Collection Dashboard

The **Comments Collection** page lists post title, subreddit, original comment count, collected count,
status, last collection time, and attempts. Use the Bootstrap status filters for pending, processing,
completed, partial, and failed posts.

Actions:

- **Comments** — open the saved comment thread.
- **Collect Comments** — queue a pending post immediately.
- **Retry Collection** — queue a failed or partial post again.
- **Recollect Comments** — confirm and queue a completed post for explicit refresh.
- **Error** — open the last collection error in a modal.

Manual actions are AJAX-based: the button shows a loading/Collecting state, repeated clicks are
prevented, a toast reports success or failure, and the dashboard polls the post status until the job
reaches a terminal state. No full page reload is required. Manual collection bypasses the automatic
waiting period and works even when automatic collection is disabled.

Retry and recollect are disabled when approved Reddit API credentials are not configured.

## Comments Collection Modes

- **Automatic:** scheduler dispatches eligible posts to the queue.
- **Manual:** use the **Collect / Retry / Recollect** button beside a post on Reddit Posts, post details,
  or the Comments Collection page. Manual actions dispatch the same per-post queue job as automatic
  collection.

Post details show the comment collection status (`pending`, `processing`, `completed`, `partial`,
`failed`), attempts, collection start time, collection time, and the last error. Failed and partial posts retry until
`REDDIT_COMMENTS_MAX_ATTEMPTS` is reached. Completed posts are not processed again unless explicitly
refreshed:

```bash
php artisan reddit:collect-comments --post=123 --refresh
```

Comment collection never triggers DeepSeek analysis automatically.

## JSON Import

Select an existing subreddit, paste a complete Reddit listing JSON response into the textarea, and click **Import JSON**. The import uses AJAX and returns a summary of total posts found, new posts imported, duplicate posts skipped, invalid posts skipped, and failed records (if any). Re-importing the same post skips the duplicate and continues with new posts. Qualification runs automatically. No Reddit URL is required. Use **Clear** to reset the form.

## Collection Logs

Review run type, timing, duration, posts, qualification counts, comments, errors, and status. Manual imports are recorded with type `import`; older initial, regular, and comment runs remain as archived history.

## Settings

Configure post qualification thresholds, Reddit comments collection, and the AI provider. Enter non-negative **Minimum Upvotes** and **Minimum Comments** values; both must be met for a post to qualify.

### Reddit Comments Collection Settings

- **Enable Automatic Comments Collection** — Enabled/Disabled.
- **Scheduler Check Interval** — 1, 5, 10, 15, 30 minutes, 1, 2, or 6 hours.
- **Comments Collection Waiting Time** — Immediately, 15/30 minutes, 1/2/6/12/24 hours.

The Laravel scheduler checks every minute but dispatches automatic jobs only when enabled and the
interval has elapsed. Disabling automatic collection does **not** disable the manual **Collect / Retry /
Recollect** buttons. Settings are database-backed and apply dynamically.

The AI provider section uses OpenAI Compatible, Chat Completions API, Base URL, API key, and Model IDs. The provider key is encrypted at rest and never rendered back into the page.

### Qualification examples

| Minimum Upvotes | Minimum Comments | Post Upvotes | Post Comments | Result |
|---:|---:|---:|---:|---|
| 5 | 5 | 10 | 8 | Qualified |
| 20 | 10 | 25 | 15 | Qualified |
| 20 | 10 | 15 | 25 | Pending |
| 50 | 30 | 45 | 20 | Pending |

## Important

AI findings are hypotheses. They do not prove demand, revenue, or willingness to pay. Validate externally.
