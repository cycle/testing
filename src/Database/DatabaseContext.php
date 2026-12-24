<?php

declare(strict_types=1);

namespace Cycle\Testing\Database;

use Cycle\Database\Database;
use Cycle\Database\DatabaseManager;
use Cycle\Database\Driver\DriverInterface;
use Cycle\Database\Driver\PDOInterface;
use Cycle\Testing\Database\Mock\WrapDriverTrait;

/**
 * The database services of one test case, handed to {@see DatabaseAware::attachDatabase()}.
 */
final class DatabaseContext
{
    public function __construct(
        public readonly Driver $driver,
        public readonly ConnectionPool $pool,
        private readonly bool $wrap = false,
    ) {}

    public function dbal(): DatabaseManager
    {
        return $this->pool->manager($this->wrap);
    }

    public function database(?string $name = null): Database
    {
        $database = $this->dbal()->database($name);
        \assert($database instanceof Database);

        return $database;
    }

    /**
     * @return class-string<DriverInterface>|null The driver class replacing the default one, if any.
     */
    public function driverClass(): ?string
    {
        return $this->wrap ? $this->driver->wrapDriverClass() : null;
    }

    public function queryLog(): QueryLog
    {
        return $this->pool->queryLog;
    }

    /**
     * The driver of `default`; under `#[WrapDriver]` it is the instrumented one (see {@see WrapDriverTrait}).
     */
    public function connection(): DriverInterface
    {
        return $this->database()->getDriver();
    }

    /**
     * The server version reported by PDO, e.g. `8.0.36` for MySQL or `11.8.10-MariaDB-ubu2404` for MariaDB, which
     * `version_compare()` ranks like a MySQL version: check the driver before comparing.
     */
    public function serverVersion(): string
    {
        $driver = $this->connection();
        $driver->connect();
        /** @var \PDO|PDOInterface $pdo */
        $pdo = (new \ReflectionMethod($driver, 'getPDO'))->invoke($driver);

        return (string) $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
    }
}
