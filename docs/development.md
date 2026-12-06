# Development

## Environment

Everything runs in Docker through [Laravel Sail](https://laravel.com/docs/sail): a PHP 8.4 app container, MySQL
8.4 and Mailhog (`docker-compose.yml`, `docker/8.4/Dockerfile`). Run **all** PHP, Composer and Artisan commands
through `vendor/bin/sail`. The `Makefile` wraps the common ones; run `make help` for the list.

```sh
vendor/bin/sail artisan <command>      # migrate, tinker, ...
vendor/bin/sail composer <command>
```

> The Dockerfile's base image and its third-party APT repositories (ondrej/php, NodeSource, pgdg) must stay on
> the same Ubuntu codename (currently `noble`, 24.04). Don't bump `FROM ubuntu:...` without updating them, or
> `apt-get install` fails with unsatisfiable dependencies.

## Tests

```sh
make tests                                                   # whole suite
vendor/bin/sail artisan test tests/Feature/DeviceControllerTest.php
vendor/bin/sail artisan test --filter testMethodName
```

- `tests/Feature` covers the controllers end to end (HTTP and database assertions); `tests/Unit` is sparse.
- Model factories exist for `Device`, `Sensor`, `Point` (`DataPointsFactory`) and `User`.
- Tests use an in-memory SQLite database, so they don't touch your development data. `phpunit.xml` also pins
  `REGISTRATION_ENABLED=false`, so your local `.env` can't change the results; tests that need registration on
  set `config(['auth.registration_enabled' => true])`.
- Follow the existing `Feature` test structure when adding an endpoint.

## Code style

[Laravel Pint](https://laravel.com/docs/pint) with the `laravel` preset (`.styleci.yml`).

```sh
make pint        # fix
make pint-test   # check only
```

## Frontend assets

There is no Node toolchain. AdminLTE, FontAwesome, jQuery and Bootstrap are pre-built files committed in
`resources/css`, `resources/js` and `resources/plugins`. `tools/build-assets.php` copies them into `public/`;
it is wired to composer's `post-install-cmd` and `post-update-cmd`, so `composer install` refreshes `public/`.
After editing a vendored asset without touching `composer.json`, run:

```sh
vendor/bin/sail composer build-assets
```

## Continuous integration

`.github/workflows/tests.yml` runs on every push. It runs on the GitHub runner directly (no Docker): PHP 8.4,
`composer install`, then PHPUnit against SQLite (`database/database.sqlite`). Sail is only a local convenience.

## Dependencies

- Versions in `composer.json` are pinned exactly (no `^`); [Renovate](https://docs.renovatebot.com/)
  (`renovate.json`) opens the update pull requests and automerges patch, minor, pin and digest updates.
- Check for known vulnerabilities with `vendor/bin/sail composer audit`.

## Demo data

`artisan db:seed` creates an `admin@example.com` user (password `12345678`), 100 fake devices, sensors and data
points. Development only.
