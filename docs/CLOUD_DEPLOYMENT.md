# Cloud deployment

This project can run on any provider that supports a Docker container and a MySQL-compatible managed database. The container listens on port `80` by default and automatically honours a platform-provided `PORT` value.

## Production release checklist

1. Create a managed MySQL or MariaDB database and a dedicated, non-root application user. Restrict database network access to the application service only.
2. Build this repository with the root [Dockerfile](../Dockerfile). Its Apache document root is `public/`, so application source, database exports, storage, and operational scripts are not publicly served.
3. Configure the environment in your cloud provider's secret manager using [.env.cloud.example](../.env.cloud.example) as the key list. Do not upload the local `.env` file or any `storage/` content.
4. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` and `DARAJA_CALLBACK_BASE_URL` to the final HTTPS URL, `SESSION_SECURE=true`, and `CSP_ENABLED=true`.
5. Attach persistent storage at `/var/www/chama/storage` when using filesystem sessions or retaining logs. A managed database must provide the durable financial record; do not rely on the container filesystem for backups.
6. Run the migration once as a release command before routing users to the new version:

   ```sh
   php scripts/migrate.php
   ```

   Do not run the sample seed script in production.
7. Configure the platform's liveness probe as `GET /health` and its readiness probe as `GET /ready`. `ready` returns `503` until the database and the `users` table are available.
8. Require HTTPS at the cloud load balancer or reverse proxy. The app recognises `X-Forwarded-Proto`, uses secure production cookies, and sends HSTS once the request is HTTPS.

## Local container verification

Keep Docker Compose credentials separate from the existing XAMPP `.env` file:

```powershell
Copy-Item .env.compose.example .env.compose
docker compose --env-file .env.compose up --build -d
docker compose --env-file .env.compose exec app php scripts/migrate.php
Invoke-WebRequest http://localhost:8080/health
Invoke-WebRequest http://localhost:8080/ready
```

Stop the local stack with `docker compose --env-file .env.compose down`. Add `--volumes` only when you intentionally want to remove the local database and stored session/log data.

## Shared hosting without Docker

Set the web/document root to this project's `public/` directory, enable Apache `mod_rewrite`, and use the included [public/.htaccess](../public/.htaccess). Keep the project root outside the document root. Configure the same production environment values, make `storage/` writable by the web process, and run `php scripts/migrate.php` through the host's release/SSH command facility.

## Scaling and backups

The included setup is correct for one application instance. Before scaling horizontally, use a shared session store or enable provider session affinity; filesystem sessions are not shared automatically between containers. Use the cloud provider's managed-database backup and point-in-time recovery features for production. The Windows/Google Drive backup scripts are local-operator tooling, not a production cloud backup strategy.

## Daraja cutover

Keep Daraja disabled until the final domain has a valid TLS certificate and public callback reachability. Before enabling production credentials, set the exact final `DARAJA_CALLBACK_BASE_URL`, register the callback URLs, perform a controlled payment test, and verify callbacks and ledger entries in `/audit`.
