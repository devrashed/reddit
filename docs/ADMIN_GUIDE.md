# Administrator Guide

## Subreddits

Add, edit, activate, pause, search, filter, and delete communities.

## JSON Import

Select a subreddit, paste a complete Reddit listing JSON response, and click **Import JSON**. The import
returns a summary of total, new, duplicate, invalid, and failed records. Qualification runs automatically.

## Reddit Posts

Browse stored posts with server-side search, subreddit, qualification, date, score, comment-count, and
AI-status filters; sorting; pagination; and AJAX refresh. Post details show content, engagement,
qualification, original Reddit link, and AI analysis state.

## AI Analysis

Configure the OpenAI-compatible provider under **Settings → AI provider**. Analysis is manual:

- **Analyze** creates version 1.
- **View Analysis** opens a cached report without another provider call.
- **Re-analyze** requires confirmation and creates a new version.
- Processing and failed states are shown separately.

The AI prompt uses the selected post's title, description, and engagement data. It does not use collected
comments.

## Qualification Settings

Configure non-negative **Minimum Upvotes** and **Minimum Comments**. Both must be met for qualification.
Pending posts can be rechecked with:

```bash
php artisan reddit:recheck-pending-posts
```

## Collection Logs

Historical logs remain available. Comment collection has been removed from the application.
