# Troubleshooting

## Login or permissions

Confirm the seeded admin user and `is_admin` flag. Clear config cache after environment changes.

## JSON import fails

Check:

- Valid JSON syntax
- `data.children` listing structure
- Selected subreddit exists
- Payload size limits
- Individual posts contain `id`, `title`, and `created_utc`

## AI provider cannot be reached

Check:

- Base URL and model ID
- API key configured
- Outbound HTTPS access
- PHP CA bundle (`APP_CA_BUNDLE` or `openssl.cafile`)
- `storage/logs/laravel.log`

A cURL error about trust anchors usually means an invalid CA file path.

## AI report fails or is invalid

Review the saved failed analysis version and Laravel log. Retry Analysis creates a new version. Re-analysis
is explicit.

## No scheduled tasks

Expected. Comment collection and its scheduler were removed.

## Tests touch the wrong database

Tests must use SQLite. Run:

```bash
php artisan config:clear
php artisan test
```

The test base class refuses to run if the active connection is not SQLite.
