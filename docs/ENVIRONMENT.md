# Environment Configuration

Copy `.env.example` to `.env`; never commit `.env` or real credentials.

| Variable | Purpose |
|---|---|
| `APP_NAME` | Application name |
| `APP_ENV` | `local`, `staging`, or `production` |
| `APP_DEBUG` | `true` locally, `false` in production |
| `APP_URL` | Public application URL |
| `APP_TIMEZONE` | Application timezone; default `Asia/Dhaka` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT` | Database host and port |
| `DB_DATABASE` | `reddit_ideas` |
| `DB_USERNAME`, `DB_PASSWORD` | Database credentials |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `DB_QUEUE_RETRY_AFTER` | Queue retry window; default `900` |
| `LOG_CHANNEL`, `LOG_STACK` | Error logging channels |
| `DEEPSEEK_API_KEY` | Optional server-side fallback; UI provider key is encrypted in DB |
| `DEEPSEEK_BASE_URL` | Fallback OpenAI-compatible base URL |
| `DEEPSEEK_MODEL` | Default model fallback |
| `DEEPSEEK_TIMEOUT` | DeepSeek request timeout |
| `DEEPSEEK_RETRY_ATTEMPTS` | DeepSeek retry attempts |
| `REDDIT_IMPORT_MAX_CHARACTERS` | Server-side pasted JSON character limit; default `8000000` |
| `REDDIT_IMPORT_REQUEST_MAX_BYTES` | Import request byte cap; default `16000000` |
| `REDDIT_CLIENT_ID` | Approved Reddit OAuth API client ID |
| `REDDIT_COMMENTS_PROVIDER` | Optional provider class implementing `RedditCommentProvider`; defaults to the OAuth provider |
| `REDDIT_CLIENT_SECRET` | Approved Reddit OAuth API client secret |
| `REDDIT_USER_AGENT` | Descriptive Reddit API user agent |
| `REDDIT_COMMENTS_SCOPE` | `all` or `qualified`; default `all` |
| `REDDIT_COMMENTS_BATCH_SIZE` | Jobs dispatched per scheduler run; default `25` |
| `REDDIT_COMMENTS_MAX_ATTEMPTS` | Maximum job/collection attempts; default `3` |

Automatic collection enabled state, scheduler dispatch interval, and post-import waiting time are
database-backed Admin Settings, not environment variables.
| `REDDIT_COMMENTS_LOCK_SECONDS` | Per-post overlap lock; default `600` |
| `REDDIT_COMMENTS_UNIQUE_FOR` | Unique job lock duration; default `3600` |
| `REDDIT_COMMENTS_JOB_TIMEOUT` | Job timeout in seconds; default `120` |
| `REDDIT_COMMENTS_RATE_LIMIT` | Jobs per minute across workers; default `30` |
| `REDDIT_COMMENTS_HTTP_TIMEOUT` | Provider HTTP timeout; default `20` |
| `REDDIT_COMMENTS_CONNECT_TIMEOUT` | Provider connection timeout; default `10` |

Administrator bootstrap values:

```env
ADMIN_NAME="Administrator"
ADMIN_EMAIL=
ADMIN_PASSWORD=
```

Comment collection requires approved Reddit API access. Configure the credentials only when the
application is authorized to use that API. Direct `.json` endpoints are not used.

Manual JSON import also respects PHP `post_max_size`. For large imports, configure
`post_max_size=20M` or higher and set the web server request body limit accordingly, for example Nginx
`client_max_body_size 20m`. Oversized import requests return HTTP 413 with a size-limit message.

After changing environment values:

```bash
php artisan config:clear
```

The preferred configuration is **Admin → Settings → AI provider** with Provider, API type, Base URL, API key, and Model IDs. The API key is encrypted in the dedicated `ai_provider_configs` table, never in the ordinary settings table or frontend. `.env` values remain a fallback. Never commit real credentials or include them in documentation examples.
