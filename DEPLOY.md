# Deploying the CleanCity API on free hosting (Render + Neon)

This branch (`deploy/free-hosting`) makes the app runnable on a container host
with an ephemeral filesystem, and keeps local development unchanged.

## What changed

| File | Why |
| --- | --- |
| `Dockerfile` | Builds the frontend assets, installs PHP 8.4 + Apache + the extensions Laravel needs, serves `public/` on the port the platform provides. |
| `docker/start.sh` | Moves Apache onto `$PORT`, caches config at run time, optionally runs migrations, then starts Apache. |
| `docker/apache-vhost.conf` | Document root is `public/`, `FallbackResource` so pretty URLs work. |
| `docker/mpm-prefork.conf` | Small prefork pool so the process fits in 512 MB. |
| `.dockerignore` | Keeps `vendor/`, `node_modules/`, `.env` and build output out of the image. |
| `config/uploads.php` | New: which disk uploads use (`UPLOADS_DISK`, default `public`) and how long signed URLs last. |
| `app/Support/Uploads.php` | New: one place that resolves the upload disk and turns a stored path into a URL. |
| `app/Services/ReportService.php` | Uploads go to `Uploads::disk()` instead of the hardcoded `public` disk. |
| `app/Traits/UploadImageTrait.php` | Same, plus delete/url through the configured disk. |
| `app/Jobs/ProcessImageUpload.php` | No longer assumes the upload has a local filesystem path (object storage has none). |
| `app/Models/ReportImage.php` | Adds an `image_url` attribute resolved from the stored path; `image_path` is unchanged. |
| `.env.example` | Documents `UPLOADS_DISK` and the `AWS_*` block; existing defaults untouched. |

Local behaviour is identical: with no new env vars, uploads still land in
`storage/app/public` and URLs are the same as before.

## Environment variables at deploy time

Required:

| Variable | Value on Render |
| --- | --- |
| `APP_NAME` | `CleanCity` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | output of `php artisan key:generate --show` |
| `APP_URL` | `https://<service-name>.onrender.com` |
| `LOG_CHANNEL` | `stderr` (so logs land in the Render log stream) |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | the Neon connection string, `postgresql://user:pass@host/db?sslmode=require` |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `cookie` (file sessions vanish when the container restarts) |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |
| `UPLOADS_DISK` | `s3` once object storage exists, otherwise `public` (uploads then vanish on restart) |
| `FILESYSTEM_DISK` | `local` (only used for framework files) |

Only when `UPLOADS_DISK=s3`:

| Variable | Value |
| --- | --- |
| `AWS_ACCESS_KEY_ID` | access key from the storage provider |
| `AWS_SECRET_ACCESS_KEY` | secret key |
| `AWS_DEFAULT_REGION` | region the provider gave (any value if it does not use regions) |
| `AWS_BUCKET` | bucket name |
| `AWS_ENDPOINT` | provider's S3 endpoint URL |
| `AWS_URL` | public base URL for the bucket, if it serves public objects |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` for most non-AWS providers |

Optional:

| Variable | Default | Meaning |
| --- | --- | --- |
| `RUN_MIGRATIONS` | `true` | Run `php artisan migrate --force` on boot. |
| `UPLOADS_TEMP_URL_MINUTES` | `360` | Lifetime of signed URLs for a private bucket. |
| `PORT` | `8080` | Injected by the platform. |

## Render setup

1. New → Web Service → Build and deploy from a Git repository → this repo.
2. Runtime: Docker. Render picks up the `Dockerfile`; no build or start command
   is needed.
3. Instance type: Free. Health check path: `/up`.
4. Add the environment variables above, deploy.
5. The free instance sleeps after 15 minutes without traffic and takes about a
   minute to wake on the next request.

## Neon setup

1. Create a project, copy the connection string.
2. Put it in `DB_URL` with `sslmode=require`; set `DB_CONNECTION=pgsql`.
3. Migrations run on boot. Seed data (`php artisan db:seed --force`) has to be
   run once from the Render shell, which the free plan does not include - do it
   from a local machine against the same `DB_URL`, or add it to `start.sh` with
   a flag.

## Notes and known limits

- No queue worker and no scheduler on the free plan; `QUEUE_CONNECTION=sync`
  and `CACHE_STORE=file` keep the app working without them.
- Uploads must move to object storage, or every restart loses the photos.
- Postgres replaces MySQL here. The migrations contain no raw SQL, so they are
  portable, but the queries have not been exercised against Postgres yet.
