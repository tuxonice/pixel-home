# Pixel Home

[![tests](https://github.com/tuxonice/pixel-home/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/tuxonice/pixel-home/actions/workflows/tests.yml)

A small Laravel web app that collects readings from [Shelly](https://www.shelly.com/) devices (smart plugs and
sensors) and shows them on a dashboard. Devices push their sensor values over HTTP; Pixel Home stores them and
renders graphs with min / average / max for any period.

> This is a work in progress, single-maintainer project.

## Features

- **Devices and sensors**: manage the Shelly devices you own and the kinds of measurements they report
  (temperature, humidity, power, ...), including units and an active flag.
- **Push endpoint**: devices report values with a plain HTTP `GET`, authorized by a per-device code.
- **Graphs**: pick a device, a sensor and a date range; times are shown in your own timezone.
- **Data points**: a paginated table with the raw readings, filterable by device and sensor.
- **Access restriction** (optional): only allow chosen IP addresses and countries, everyone else gets a 404.
- **Closed registration**: new accounts can't be created (and passwords can't be reset by email) unless you set
  `REGISTRATION_ENABLED=true`.

## Stack

Laravel 13, PHP 8.4+, MySQL 8.4 (SQLite in CI), server-rendered Blade views styled with a vendored
[AdminLTE](https://adminlte.io/) build. There is no Node/npm toolchain.

## Quick start

Local development runs in Docker through [Laravel Sail](https://laravel.com/docs/sail). Requirements: Docker
with the Compose plugin, and `make` (optional).

```sh
git clone https://github.com/tuxonice/pixel-home.git
cd pixel-home
cp .env.example .env
```

Set the database values in `.env` (the Sail MySQL container reads them), for example:

```dotenv
DB_HOST=mysql
DB_DATABASE=pixel_home
DB_USERNAME=sail
DB_PASSWORD=password
```

The first install needs a throwaway container because `vendor/bin/sail` doesn't exist yet:

```sh
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/opt" -w /var/opt \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

Then start Sail and set the app up:

```sh
make start                              # vendor/bin/sail up -d
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate --seed  # --seed adds demo data, skip it for an empty database
```

The app is served on <http://localhost> (change the port with `APP_PORT` in `.env`) and Mailhog on
<http://localhost:8025>. The seeder creates a user `admin@example.com` with the password `12345678`: **never
seed a production database**. Without `--seed` you have no user yet: set `REGISTRATION_ENABLED=true` in `.env`
and register one at <http://localhost/register>, then set it back to `false`.

> Run every PHP, Composer and Artisan command through `vendor/bin/sail`, not a host PHP install.

## Everyday commands

| Command | What it does |
|---|---|
| `make start` / `make stop` | Start / stop the containers |
| `make tests` | Run the test suite |
| `make pint` | Fix code style |
| `make pint-test` | Check code style without changing files |
| `make composer-install` | Install PHP dependencies in the container |
| `make help` | List every target |

## Documentation

- [Architecture](docs/architecture.md): domain model, routes and how a request flows through the app
- [Device integration](docs/device-integration.md): the push endpoint and a Shelly script example
- [Configuration](docs/configuration.md): environment variables, including access restriction
- [Development](docs/development.md): tests, code style, frontend assets, CI and dependency updates
- [Deployment](docs/deployment.md): the `tools/deploy.sh` release script

`CLAUDE.md` holds the same information condensed for AI coding assistants.
