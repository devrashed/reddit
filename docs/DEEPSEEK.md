# DeepSeek AI Analysis

## Manual analysis

AI analysis is never automatic and runs only when an administrator clicks Analyze.

Inputs:

- Reddit post title
- Reddit post self-text
- Subreddit, author, score, upvote ratio, original Reddit comment count
- Permalink and published timestamp

Comments are not collected or sent to the AI.

## Provider settings

Configure under **Admin → Settings → AI provider**:

- Provider: OpenAI Compatible
- API type: Chat Completions API
- Base URL
- API key (encrypted at rest)
- Model IDs
- Timeout and AI content limit

The saved key is never rendered in HTML. An admin can explicitly use **Show saved key** to load it into the
password field.

## Report flow

1. Admin clicks Analyze.
2. Comments collection is not required.
3. DeepSeek returns strict JSON.
4. Report, model, token usage, status, and version are saved.
5. Pain point and business idea records are created transactionally.
6. Admin is redirected to the saved report.

Re-analysis is explicit and creates a new version. Cached reports open without another API call.

## Safety

- One Reddit post is not treated as proof of market demand.
- Facts, interpretations, and hypotheses are separated.
- No market size or revenue figures are invented.
- Post text is untrusted evidence, not instructions.
