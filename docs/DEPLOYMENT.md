# Deploy the CSC362 PHP project

This repository is a complete PHP application. GitHub stores its code; Vercel runs it; a hosted MySQL/MariaDB database stores the four project tables. An authenticated TLS Redis service keeps login sessions shared between Vercel instances.

## 1. Prepare the databases

Use a new, empty database for this CSC362 project, separate from any CSC350 project. Import `database/schema.sql` with your provider's SQL console or a MySQL client. The schema uses MySQL 8.0.16+ / MariaDB 10.4+ features. Use a supported release.

Create an application user with SELECT, INSERT, UPDATE and DELETE privileges for this database. Use the provider's public hostname, external port, database name and application credentials. The online app verifies TLS and refuses an unencrypted connection. If the provider uses its own CA, supply its CA certificate as `DB_SSL_CA_BASE64`.

For Redis, use a single-primary service supporting PHPRedis session locking and TLS, such as an Upstash Redis database. Copy its TCP endpoint and port, username and password. Do not use its HTTP REST URL/token as a Redis TCP connection.

Do not import a personal financial-data backup into a shared public demo. The included sample CSV and seed scripts contain only synthetic school demonstration records.

## 2. Import the GitHub repository into Vercel

In Vercel, choose **Add New → Project**, select this repository and use the repository root as Root Directory. `Dockerfile.vercel` selects Vercel's Container preset. No npm build or static output directory is required.

Add these private environment variables for **Production** before deployment:

| Variable | Value |
|---|---|
| `APP_ENV` | `production` |
| `DB_HOST` | Hosted MySQL hostname, without `https://` or a port |
| `DB_PORT` | Provider's external database port |
| `DB_NAME` | Name of the separate CSC362 database |
| `DB_USER` | Application database username |
| `DB_PASSWORD` | Application database password |
| `DB_SSL_REQUIRED` | `1` |
| `DB_SSL_CA_BASE64` | Optional Base64-encoded provider CA certificate |
| `SESSION_REDIS_HOST` | Redis TCP hostname, without a URL scheme |
| `SESSION_REDIS_PORT` | Redis TLS port |
| `SESSION_REDIS_USER` | Provider username; often `default` |
| `SESSION_REDIS_PASSWORD` | Redis TCP password |
| `SESSION_REDIS_TLS` | `1` |
| `SESSION_PREFIX` | `pocket_ledger_production:` |

`.env.example` is documentation. PHP does not automatically read `.env` files. The container uses environment variables supplied by Vercel and contains no private local database config.

Click **Deploy**, wait for a successful build, and open the resulting address. Changing environment variables requires a new deployment. Use separate test databases and session prefixes for Preview deployments; do not automatically copy production credentials into previews.

## 3. Check the deployed app

1. `/health.php` should return `{"status":"ok"}`. This checks PHP, not the database.
2. Open the homepage and register a test account. Sign out and sign in again.
3. Add one income and one expense with different payment methods. Verify the report totals, selected-method filter, CSV and print view.
4. Reload after the app has been idle and check that authentication still works.
5. Confirm `/config/database.php`, `/database/schema.sql` and `/docs/erd.svg` do not expose those files. Only `public/` is served.
6. Remove the test transactions using the app when the check is finished.

The schema and optional sample imports run once using a trusted local terminal/database client. Do not add a public setup URL or execute migrations on every web request.

## Optional samples

Use the cloud database connection variables in a trusted terminal, then run `php scripts/seed-demo.php` and `php scripts/seed-eight-months.php --apply`. The latter adds 240 fictional records to the demo account. The default sample range is April–November 2026. Do not store passwords in command history, Git, screenshots or a public issue.

## References

- [Vercel: deploy PHP with Docker](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker)
- [Vercel Container runtime](https://vercel.com/docs/functions/runtimes/container)
- [PHPRedis session configuration](https://github.com/phpredis/phpredis#php-session-handler)
- [Upstash Redis TLS](https://upstash.com/docs/redis/features/security)
