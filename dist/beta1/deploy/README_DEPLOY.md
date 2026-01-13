# CRM Shared Hosting Deployment (beta1)

This package is designed for shared hosting with `public_html` as the document root.

## What’s inside
- `public_html/` → web root (index.php, .htaccess, build assets, public assets)
- `app/` → full Laravel application (artisan, vendor, bootstrap, storage, etc.)
- `deploy/` → deployment docs and env template

## Upload + extract
1) Upload the zip file to your hosting account (home directory).
2) Create a new folder such as `crm-release` and extract the zip there.
3) You will now have:
   - `crm-release/public_html`
   - `crm-release/app`

## Move into place
1) Backup your current `public_html` if needed.
2) Copy or move `crm-release/public_html/*` into your actual `public_html`.
3) Copy or move `crm-release/app` to your home directory (for example: `~/app`).

Your final layout should be:
- `/home/<cpanel_user>/public_html`
- `/home/<cpanel_user>/app`

If you want a different path, update `public_html/index.php` and point to your app path:
- `require __DIR__.'/../app/vendor/autoload.php';`
- `require_once __DIR__.'/../app/bootstrap/app.php';`
- `__DIR__.'/../app/storage'`

## Configure environment
1) Copy the env template:
   - `cp /home/<cpanel_user>/app/deploy/env.example.production /home/<cpanel_user>/app/.env`
2) Edit `~/app/.env` and set:
   - `APP_URL`
   - `DB_DATABASE`
   - `DB_USERNAME`
   - `DB_PASSWORD`
   - `DB_HOST` (if different)

## Required commands (SSH or cPanel Terminal)
Check which PHP binary works first:
1) `php -v`
2) `php82 -v`
3) `php83 -v`

Then run these from your home directory:
1) `cd /home/<cpanel_user>/app`
2) `php artisan key:generate`
3) `php artisan migrate --force`
4) `php artisan config:cache`
5) `php artisan view:cache`

## Storage uploads
If you use file uploads, create the storage link:
- `php artisan storage:link`

If symlinks are not allowed, copy instead:
- `cp -R /home/<cpanel_user>/app/storage/app/public /home/<cpanel_user>/public_html/storage`

## Permissions
Ensure these folders are writable:
- `/home/<cpanel_user>/app/storage`
- `/home/<cpanel_user>/app/bootstrap/cache`

SSH:
- `chmod -R ug+rw /home/<cpanel_user>/app/storage /home/<cpanel_user>/app/bootstrap/cache`

cPanel File Manager:
- Select the folders → Permissions → set to 775 (or 755 if required by host).

## Config cache note
`php artisan config:cache` locks environment values into cache. If you change `.env` later:
1) `php artisan config:clear`
2) `php artisan config:cache`

## Troubleshooting
- 500 error: check that `~/app/storage` and `~/app/bootstrap/cache` are writable.
- White page: ensure `APP_KEY` is set and `APP_DEBUG=false` in production.
- Assets missing: confirm `public_html/build` exists and files were built.
- Wrong URL: update `APP_URL` in `.env`, then run `php app/artisan config:cache`.
