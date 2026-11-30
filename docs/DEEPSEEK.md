# DeepSeek API Setup

## Admin Provider Interface

Configure credentials under **Admin → Settings → AI provider** using the exact fields:

| Field | Value |
|---|---|
| Provider | OpenAI Compatible |
| API type | Chat Completions API |
| Base URL | `https://api.deepseek.com` or an OpenAI-compatible gateway URL |
| API key | Your provider key |
| Model IDs | `deepseek-chat`, `deepseek-reasoner`, or gateway model ID |

The API key is encrypted at rest in the dedicated `ai_provider_configs` table and is never sent to
JavaScript or rendered in HTML. Leaving the key blank retains the currently saved key.

The `.env` values below remain a fallback when no encrypted database key is present:

```env
DEEPSEEK_API_KEY=
DEEPSEEK_BASE_URL=https://api.deepseek.com
DEEPSEEK_MODEL=deepseek-chat
DEEPSEEK_TIMEOUT=60
DEEPSEEK_RETRY_ATTEMPTS=2
```

Changing `APP_KEY` makes the encrypted provider key unreadable, so re-enter it after key rotation.

## Admin AI Limits

Configure under **Admin → Settings → AI analysis limits**:

- AI request timeout
- Number of saved comments sent
- Evidence character limit

Provider/model settings live in the AI provider section, not in the ordinary settings table.

## Manual Workflow

AI analysis is never automatic. A post is eligible only when comments collection is `completed`, or
when the administrator explicitly approves analysis of a `partial` collection.

1. Admin opens a Reddit post and clicks **Analyze**.
2. The post title, description, subreddit, upvotes/score, upvote ratio, original comment count, saved
   comments, comment scores, parent references, and nested reply depth are packaged.
3. The prompt asks for pain points, user problems, frustrations, feature requests, solution
   limitations, unsolved/repeated problems, business opportunities, SaaS ideas, and target audience.
4. Jokes, sarcasm, general discussion, irrelevant comments, and simple acknowledgements must be
   distinguished from genuine pain points.
5. DeepSeek returns strict JSON.
6. The report, model, token usage, status, and version are saved.
7. Pain point and business idea records are created transactionally.
8. The admin is redirected to the saved report.

Saved reports open without another API call. **Re-analyze** requires confirmation and creates a new version.

## Safety Rules

The prompt instructs the model not to invent market size, revenue, demand, or willingness to pay. A single Reddit post is not proof of demand. Evidence is separated into supported facts, AI interpretations, and hypotheses.

## Errors

- Missing key: configuration error, no external call
- 401: credentials rejected
- 402: insufficient credits
- 429: bounded retries, then safe error
- Timeout/network/5xx: bounded retries
- Invalid/empty/incomplete JSON: failed analysis record

Failed analyses can be intentionally retried. Concurrent analysis for one post is blocked by cache lock, status checks, and a version unique constraint.

## Cost Control

- Only one post and bounded saved comments are sent.
- Ineligible comment collection status is blocked before any provider call.
- Partial collections require explicit `approve_partial` confirmation.
- Saved reports are reused.
- Re-analysis is explicit.
- Comment count and content limits are configurable.
- Token usage is stored when returned; missing values remain null.
