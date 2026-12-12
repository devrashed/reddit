# Environment Configuration

Copy `.env.example` to `.env` and configure the application.

## Application

| Variable | Purpose |
|---|---|
| `APP_NAME` | Application name |
| `APP_ENV` | Environment name |
| `APP_KEY` | Encryption key |
| `APP_DEBUG` | Debug mode; `false` in production |
| `APP_URL` | Application URL |
| `APP_CA_BUNDLE` | Optional valid CA bundle path for PHP cURL |
| `AUTH_EMAIL_VERIFICATION` | Require email verification before sign-in and for protected areas (`true`/`false`, default `true`) |

## Database

| Variable | Purpose |
|---|---|
| `DB_CONNECTION` | Database driver |
| `DB_HOST` | Database host |
| `DB_PORT` | Database port |
| `DB_DATABASE` | Database name |
| `DB_USERNAME` | Database user |
| `DB_PASSWORD` | Database password |

## Queue and cache

Queue/cache configuration may remain, but no application jobs are scheduled or queued.

## DeepSeek

| Variable | Purpose |
|---|---|
| `DEEPSEEK_API_KEY` | Server-side fallback API key |
| `DEEPSEEK_BASE_URL` | Provider base URL |
| `DEEPSEEK_MODEL` | Default model |
| `DEEPSEEK_TIMEOUT` | Request timeout |
| `DEEPSEEK_RETRY_ATTEMPTS` | Retry attempts |

Provider values may also be saved through Admin Settings; the database key is encrypted.

## After changes

```bash
php artisan optimize:clear
```

Restart PHP-FPM/Apache after changing environment values.
