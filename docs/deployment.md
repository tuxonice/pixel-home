# Deployment

Deployment is a plain shell script, `tools/deploy.sh`; it isn't driven by CI. It builds a new release next to
the previous ones and switches a symlink, so a release can be rolled back by pointing the symlink at an older
folder.

## Server layout

```
/srv/pixel-home/                 (the directory you run deploy.sh from)
├── current -> releases/<name>/public/    web server document root
├── releases/
│   ├── 20260101_120000/
│   └── ...
├── shared/
│   ├── .env                              production configuration
│   └── storage/                          logs, cache, sessions (persisted between releases)
└── deploy.sh (tools/deploy.sh)
```

The server needs PHP 8.4+ with the extensions Laravel requires, Composer, Git, and a MySQL database. Point your
web server's document root at `current`.

Create `shared/.env` (from `.env.example`, with production values and `APP_ENV=production`,
`APP_DEBUG=false`) and a writable `shared/storage` with Laravel's usual structure before the first deploy.

## Deploying

```sh
cd /srv/pixel-home
./deploy.sh              # release named after the current date and time (main branch)
./deploy.sh v1.2.0       # release named after, and checked out at, a tag or commit
```

The script:

1. creates `releases/<name>` and clones the repository into it;
2. checks out the tag or commit when one is given;
3. runs `composer install --no-dev`, which also copies the frontend assets into `public/`;
4. removes development-only files (tests, `.github`, `tools`, `docker`, ...);
5. symlinks `shared/.env` and `shared/storage` into the release;
6. re-points `current` at the new release's `public/` folder.

## After deploying

The script doesn't run migrations. Run them yourself when a release contains new ones:

```sh
cd /srv/pixel-home/releases/<name>
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Don't run `db:seed` in production: it creates a user with a known password.

## Checklist

- HTTPS in front of the app: device codes are sent with every push.
- `APP_DEBUG=false`, a unique `APP_KEY`, and a real database password.
- Registration (and password reset) is closed unless `REGISTRATION_ENABLED=true`: keep it off once your users
  exist, and decide whether to turn on [access restriction](configuration.md#access-restriction).
- Set a real `MAIL_FROM_ADDRESS` if you enable password reset.
- CI runs the tests and `composer audit` on every push, but not on a schedule: run `composer audit` now and
  then on the server's lockfile too.
