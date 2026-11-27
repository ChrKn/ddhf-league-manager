# DDHF League Manager

A web application that keeps the standings of the German Federation for Historical Fencing
([DDHF](https://ddhf.de/)): tournament results go in through a reviewed import, and the standings are
computed from them and published.

- **Live:** https://ranglisten.ddhf.de/
- **Issues and plans:** https://github.com/ChrKn/ddhf-league-manager/issues
- **Changes:** [CHANGELOG.md](CHANGELOG.md)
- **Documentation:** [docs/](docs/README.md) — scoring, imports, deployment and the reasoning behind them

## What it does

- **Public site** — standings, the tournaments they are made of, and a search over names. German at
  `/`, English under `/en`.
- **Admin panel** at `/verwaltung` — maintaining the data behind a login, including the result import
  (`/verwaltung/ergebnisimport`: upload the result sheets of an event, match the names against the
  database, review, then write) and a read-only data browser (`/verwaltung/daten`).
- **REST API** under `/api/…` — read-only, authenticated with `Authorization: Bearer <key>`. Keys are
  managed in the admin panel; example requests are in `test.http`.

## Technology

- PHP 8.5, [Laravel 13](https://laravel.com/)
- [Filament 5](https://filamentphp.com/) for the admin panel
- [OpenSpout](https://github.com/openspout/openspout) for reading and writing spreadsheets
- MySQL 8.0.3+ or MariaDB
- PHPUnit, run against an in-memory SQLite database

## Running it locally

### Requirements

- PHP 8.5 or newer, with the extensions the dependencies ask for — `php artisan deploy:check` lists
  the missing ones. The ones most often absent are `intl`, `zip` and `xmlreader`; the tests also need
  `pdo_sqlite`.
- Composer 2
- Node.js 20 or newer (development only)
- MySQL or MariaDB

### Setup

Copy `.env.example` to `.env`, set the `DB_*` values for your local database, then:

```shell
composer setup                    # dependencies, app key, migrations, frontend build
php artisan make:filament-user    # the first admin account; there is no self-registration
```

Further users can be created in the admin panel. Do not use `php artisan db:seed` for a real
database — the seeder creates fake data.

### Development

```shell
composer dev
```

starts the application on http://localhost:8000 together with a queue worker, the log stream and the
Vite dev server. The log stream (Pail) needs the `pcntl` extension, which PHP on Windows lacks; there
it is skipped and the log is in `storage/logs/laravel.log`.

### Useful commands

```shell
composer test                    # run the test suite
php artisan deploy:check         # is this machine set up the way it should be
php artisan mail:test <address>  # does mail actually leave this machine
php artisan fencers:merge …      # merge two records of the same person (--dry-run first)
```

Files that are passed around but do not belong in the repository go in `storage/exchange/`, which is
git-ignored.

## Deploying

A server needs PHP, MySQL and something that runs the scheduler every minute — nothing else, since
the queue is worked by the scheduler too:

- with a crontab: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- without one: have the host fetch `https://<host>/cron` every minute with HTTP basic auth from
  `CRON_USER` / `CRON_PASSWORD`, and set `CRON_WORKER_SECONDS` and `CRON_PHP_BINARY` (the path
  `deploy:check` prints).

Mail (only *forgot my password*) goes out over SMTP; the settings are in `.env.example`. Run
`php artisan deploy:check` after every deployment. Details, moving the data and a checklist:
[docs/deployment.md](docs/deployment.md).

## Releasing

The version lives in one place: the topmost release heading in `CHANGELOG.md`.

1. Note changes under `## Unreleased` as they are made.
2. On `develop`, rename that heading to `## x.y.z - <date>` and commit.
3. `git switch master`, `git merge --no-ff develop -m "Release x.y.z"`, `git tag vx.y.z`.

How the number is counted and what goes in the changelog: [docs/releasing.md](docs/releasing.md).

## License

MIT — see [LICENSE](LICENSE).
