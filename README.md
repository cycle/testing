<div align="center">
    <a href="https://cycle-orm.dev" target="_blank">
        <picture>
            <source media="(prefers-color-scheme: dark)" srcset="https://github.com/cycle/.github/blob/main/logo/words-vector-dark.svg?raw=true">
            <img width="50%" align="center" src="https://github.com/cycle/.github/blob/main/logo/words-vector-light.svg?raw=true" alt="CycleORM Logo">
        </picture>
    </a>
</div>

<p align="center">Shared Testo test harness for the Cycle ORM packages</p>

<div align="center">

[![Documentation](https://img.shields.io/badge/Documentation-blue?style=for-the-badge&logo=gitbook&logoColor=white)](https://cycle-orm.dev/docs)
[![Sponsor](https://img.shields.io/static/v1?style=for-the-badge&label=&message=Sponsor&logo=githubsponsors&logoColor=white&color=%23EA4AAA)](https://github.com/sponsors/cycle)
[![Discord](https://img.shields.io/discord/538114875570913290?style=for-the-badge&logo=discord&labelColor=7289d9&logoColor=white&color=39456d)](https://discord.gg/spiralphp)

[![Psalm Level](https://shepherd.dev/github/cycle/testing/level.svg)](https://shepherd.dev/github/cycle/testing)
[![Type Coverage](https://shepherd.dev/github/cycle/testing/coverage.svg)](https://shepherd.dev/github/cycle/testing)
[![Codecov](https://img.shields.io/codecov/c/github/cycle/testing/1.x?style=flat-square&logo=codecov)](https://app.codecov.io/gh/cycle/testing/tree/1.x)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat-square&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fcycle%2Ftesting%2F1.x)](https://dashboard.stryker-mutator.io/reports/github.com/cycle/testing/1.x)

</div>

<br />

A [Testo](https://github.com/php-testo/testo) test harness shared by the Cycle ORM packages. One test tree runs
as one suite per database driver; the harness owns the connections, the cleanup between tests, the test
databases in docker, and the helpers every package used to copy around.

## Get Started

### Installation

The package requires PHP 8.2+, `testo/testo` and `cycle/database`.

```bash
composer require --dev cycle/testing
```

[![PHP](https://img.shields.io/packagist/php-v/cycle/testing.svg?style=flat-square&logo=php)](https://packagist.org/packages/cycle/testing)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/cycle/testing.svg?style=flat-square&logo=packagist)](https://packagist.org/packages/cycle/testing)
[![License](https://img.shields.io/packagist/l/cycle/testing.svg?style=flat-square)](LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/cycle/testing.svg?style=flat-square)](https://packagist.org/packages/cycle/testing/stats)

The ORM helpers additionally need `cycle/orm`; `SchemaCompiler` needs `cycle/annotated` and
`cycle/schema-builder`. With `testo/bridge-mockery` installed, Mockery expectations are verified in every suite.

### Quick start

`testo.php`:

```php
<?php

use Cycle\Testing\Config;
use Cycle\Testing\Database\Layout;
use Cycle\Testing\ORM\OrmPlugin;

return Config::forPackage('cycle/orm', root: __DIR__)
    ->unit('tests/Unit')
    ->feature('tests/Feature', layout: Layout::prefixed(['secondary' => 'secondary_']), plugins: [new OrmPlugin()])
    ->regression('tests/Regression', plugins: [new OrmPlugin()])
    ->build();
```

Test tree — four kinds of tests, each a suite or one suite per driver:

```
tests/
  Unit/                    suite Unit: no database, no IO
  Feature/                 Feature/<Driver>: one feature against a real database (most tests)
    Common/                  joins every driver's suite
    SQLite/ MySQL/ MariaDB/ Postgres/ SQLServer/ Oracle/ Firebird/   joins only its own driver's suite
  Acceptance/              Acceptance/<Driver>: end-to-end scenarios through the public API; same layout
  Regression/              Regression/<Driver>: reproductions of reported issues
    Issue123/                test, entities and schema of one issue; runs on every driver
```

`feature()`, `acceptance()` and `regression()` take the same options (drivers, isolation, layout, `prepare`,
plugins, folders); `perDriver($name, $path, …)` builds any other kind.

A test:

```php
#[Test]
final class SelectTest extends DatabaseTestCase
{
    #[BeforeTest]
    public function createTables(): void
    {
        $this->makeTable('users', ['id' => 'primary', 'email' => 'string(255), nullable']);
    }

    public function selectsAll(): void
    {
        SqlAssert::same($this->database->select()->from('users'), 'SELECT * FROM {users}');
    }

    #[ExceptDriver(Driver::SQLite)]
    public function locksForUpdate(): void { /* … */ }
}
```

Testo creates **one instance per test class**, not per test: keep per-test state in `#[BeforeTest]` and
local variables, never in properties carried between tests.

## Running

```
composer db:up                                            # all servers but MariaDB, Oracle and Firebird; or: composer db:up -- mysql
vendor/bin/testo                                          # Unit + every default driver suite; down servers are skipped
vendor/bin/testo --suite=Feature/Postgres --filter=SelectTest
DB_DRIVERS=sqlite vendor/bin/testo                        # register only the SQLite suites
DB_DRIVERS=mariadb vendor/bin/testo                       # MariaDB is opt-in: composer db:up -- mariadb first
DB_DRIVERS=oracle vendor/bin/testo                        # Oracle is opt-in: composer db:up -- oracle first
DB_DRIVERS=firebird vendor/bin/testo                      # Firebird is opt-in: composer db:up -- firebird first
DB_REQUIRED=1 vendor/bin/testo --suite=Feature/MySQL --suite=Regression/MySQL   # CI: an unreachable server fails
composer db:down
```

Consumer `composer.json` scripts:

```json
"db:up": "docker compose -f vendor/cycle/testing/resources/docker/compose.yaml up -d --wait",
"db:down": "docker compose -f vendor/cycle/testing/resources/docker/compose.yaml --profile \"*\" down -v",
"test:mariadb": [
    "@putenv DB_DRIVERS=mariadb",
    "testo --suite=Feature/MariaDB --suite=Acceptance/MariaDB --suite=Regression/MariaDB"
]
```

An opt-in driver's script sets `DB_DRIVERS` itself: without it, its suites are not registered and `testo` finds no tests.

## Regression cases

`vendor/bin/cycle-testing new-case <issue>` writes a runnable case into `tests/Regression/Issue<issue>/`, in
the namespace that `autoload-dev` (PSR-4) of your `composer.json` gives that folder:

```
vendor/bin/cycle-testing new-case 482 --template=orm --dir=tests/ORM/Regression
vendor/bin/cycle-testing templates
```

| Option | Default | |
|---|---|---|
| `--template=` | `orm` | `database`, `orm` (array schema), `orm-attributes` (cycle/annotated), `orm-behaviors` (plus cycle/entity-behavior) |
| `--dir=` | `tests/Regression` | folder of the cases, relative to the project root |
| `--namespace=` | from `composer.json` | namespace of `--dir`; the case name is appended |
| `--force` | | write into an existing folder |

A repo pins its choice in a script, e.g. `"test:new-case": "cycle-testing new-case --template=orm-attributes"`,
then runs `composer test:new-case -- 482`. The templates live in [`resources/case-templates`](resources/case-templates);
a set's `template.json` may `extend` another and override only some of its files.

## Configuration

[`resources/docker/.env`](resources/docker/.env) is the single source of truth: docker compose interpolates
it and the harness reads connection defaults from it. Exported variables override it.

| Variable | Default |
|---|---|
| `DB_DRIVERS` | `sqlite,mysql,postgres,sqlserver` |
| `DB_REQUIRED` | `0` |
| `DB_SQLITE_FILE` | empty: in-memory |
| `DB_MYSQL_*` | `127.0.0.1:13306`, database `spiral`, `root`, image `mysql:8.0` |
| `DB_POSTGRES_*` | `127.0.0.1:15432`, database `spiral`, `postgres`, image `postgres:15` |
| `DB_SQLSERVER_*` | `127.0.0.1:11433`, database `tempdb`, `SA`, image `mssql/server:2022-latest` |
| `DB_MARIADB_*` | `127.0.0.1:13307`, database `spiral`, `root`, image `mariadb:11.8` |
| `DB_ORACLE_*` | `127.0.0.1:11521`, service `FREEPDB1`, `spiral`, image `gvenzl/oracle-free:23-slim-faststart` |
| `DB_FIREBIRD_*` | `127.0.0.1:13050`, database `/var/lib/firebird/data/spiral.fdb`, `spiral`, image `firebirdsql/firebird:5` |

The password is `YourStrong!Passw0rd` for every server but Oracle and Firebird (`YourStrongPassw0rd`).

MariaDB, Oracle and Firebird are opt-in: add `mariadb`, `oracle` or `firebird` to `DB_DRIVERS`; `composer db:up` starts
their services only when named, and `db:down` stops them through `--profile "*"`. MariaDB runs the MySQL driver of
cycle/database with its own `<Kind>/MariaDB` suites: `#[OnlyDriver(Driver::MySQL)]`, `#[ExceptDriver(Driver::MySQL)]` and a `MySQL/` folder
leave it out, so list `Driver::MariaDB` next to MySQL where both apply. `Driver::pick()` falls back to the `mysql`
variant. In CI, add `"mariadb"` to the `drivers` input of the `cycle/gh-actions` Testo workflow and a
`test:mariadb` script like this repository's.

Oracle needs `pdo_oci` and a cycle/database release with the Oracle driver; without them its suites are skipped, or
fail with `DB_REQUIRED=1`.
`composer test:oracle` runs `Feature/Oracle` only: cycle/orm has no Oracle support.

Firebird needs PHP 8.4+ with `pdo_firebird` and a cycle/database release with the Firebird driver; without them its
suites are skipped, or fail with `DB_REQUIRED=1`. `composer test:firebird` runs `Feature/Firebird` only: cycle/orm has
no Firebird support.

Firebird does not drop a table that another connection still uses, and waits for it with no timeout. Before every test
and before dropping tables the harness makes every pooled Firebird connection let go of the tables it read
(`FirebirdDriver::releaseTables()`). It cannot reach a statement a test keeps after it ends, or a connection the test
opened outside the pool: the next purge hangs on them, so close both within the test.

Firebird has no `DROP … CASCADE`: the purge drops every object of the user's, from triggers, views and routines to
tables, domains, sequences, roles and collations, and tries again in the next pass what a dependency kept. Procedures
that call each other cannot be dropped: the purge fails at once and names them.

A test's SQL goes to the Testo `query.sql` channel: it is printed with a failed test's output and kept for
every test in the HTML report (`vendor/bin/testo --log-html`). The driver's notices (transactions, savepoints,
insert IDs) and the harness's own queries (dropping tables, the suite's `prepare`, building the ORM schema) go
there at the `debug` level, warnings and errors keep theirs.

## What is inside

- **Suites:** `Config`, `Database\DatabasePlugin` (one per driver suite), `ORM\OrmPlugin`.
- **Isolation:** `DropTables` (default), `Transaction`, `None`; `#[Isolate]` per class or method.
- **Driver differences:** `#[OnlyDriver]`, `#[ExceptDriver]`, `Driver::pick()`, `Driver::supports(Feature)`.
- **Base classes:** `Database\DatabaseTestCase` (`makeTable()`, `db()`, `schema()`), `ORM\OrmTestCase`
  (fresh ORM per test, `withSchema()`, `save()`, heap check).
- **Assertions:** `SqlAssert`, `QueryAssert`, `SchemaAssert`.
- **Mocks:** wrap drivers (`#[WrapDriver]`), `StubDriver` + `FakePDO`, in-memory `Memory` helpers,
  `Container\SimpleContainer` (a PSR-11 container of fixed definitions).

The full reference is the agent skill [`skills/cycle-testing`](skills/cycle-testing/SKILL.md).

## Agent skills

cycle/testing comes with the `cycle-testing` [Agent Skill](https://agentskills.io) for coding agents such as
Claude Code and Codex, so an agent can write, run and debug the tests of a Cycle package: place a new test,
set up `testo.php`, start the test databases, fix a per-driver failure and port a PHPUnit test.

Install the [llm/skills](https://github.com/roxblnfk/skills) Composer plugin:

```bash
composer require --dev llm/skills
```

On every `composer install` and `update` the plugin copies the skills of the project's packages into
`.agents/skills/`, so they match the installed version of cycle/testing. The first time, it offers to link them
into the agent directories the project has, such as `.claude/skills/` for Claude Code.

### Set up by hand

If you skipped the first-run offer or installed with `--no-interaction`, create `skills.json` next to
`composer.json` and run `composer skills:update`. A `.claude/skills/` that already holds files has to be moved
out of the way first.

```json
{"aliases": [".claude/skills"]}
```

`composer skills:show` lists the skills found and where they come from.
