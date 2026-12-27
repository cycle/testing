<?php

declare(strict_types=1);

namespace Cycle\Testing\Database;

use Cycle\Database\Database;
use Cycle\Database\DatabaseManager;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Testing\Database\Attribute\WrapDriver;
use Cycle\Testing\Database\Mock\FirebirdWrapDriver;
use Cycle\Testing\Database\Mock\MySQLWrapDriver;
use Cycle\Testing\Database\Mock\OracleWrapDriver;
use Cycle\Testing\Database\Mock\PostgresWrapDriver;
use Cycle\Testing\Database\Mock\SQLiteWrapDriver;
use Cycle\Testing\Database\Mock\SQLServerWrapDriver;
use Cycle\Testing\Database\Mock\WrapDriverInterface;
use Cycle\Testing\Database\Schema\TableTrait;
use Testo\Assert;
use Testo\Common\Attribute\AssertMethod;

/**
 * Base for tests that run in a per-driver suite (`Feature/<Driver>` and the like).
 *
 * The properties are set by {@see self::attachDatabase()} before the first hook of the case runs.
 */
abstract class DatabaseTestCase implements DatabaseAware
{
    use TableTrait;

    protected Driver $driver;
    protected DatabaseManager $dbal;
    protected Database $database;
    protected DatabaseContext $context;

    #[\Override]
    public function attachDatabase(DatabaseContext $context): void
    {
        $this->context = $context;
        $this->driver = $context->driver;
        $this->dbal = $context->dbal();
        $this->database = $context->database();
    }

    /**
     * A database on the suite's connection, or on a driver variant when options are given.
     *
     * @param non-empty-string $name
     * @param array<non-empty-string, mixed> $driverConfig See {@see ConnectionPool::driver()}.
     * @param array<non-empty-string, mixed> $connectionConfig
     */
    protected function db(
        string $name = 'default',
        string $prefix = '',
        array $driverConfig = [],
        array $connectionConfig = [],
    ): Database {
        return new Database($name, $prefix, $this->context->pool->driver(
            $driverConfig,
            $connectionConfig,
            $this->context->driverClass(),
        ));
    }

    /**
     * The schema of a table in `default` (or a prefixed or reconfigured variant of it).
     *
     * @param non-empty-string $table
     * @param array<non-empty-string, mixed> $driverConfig
     */
    protected function schema(string $table, string $prefix = '', array $driverConfig = []): AbstractTable
    {
        return $this->db('default', $prefix, $driverConfig)->table($table)->getSchema();
    }

    /**
     * The table's schema as the database reports it now.
     */
    protected function fetchSchema(AbstractTable $table): AbstractTable
    {
        return $this->schema($table->getFullName());
    }

    #[\Override]
    protected function getDatabase(): Database
    {
        return $this->database;
    }

    /**
     * The instrumented driver of `default`; the case needs `#[WrapDriver]`.
     *
     * @return SQLiteWrapDriver|MySQLWrapDriver|PostgresWrapDriver|SQLServerWrapDriver|OracleWrapDriver|FirebirdWrapDriver
     */
    protected function wrapDriver(): WrapDriverInterface
    {
        $driver = $this->context->connection();
        $driver instanceof WrapDriverInterface or throw new \LogicException(
            \sprintf('Add #[%s] to %s to use the wrap driver.', WrapDriver::class, static::class),
        );

        /** @var SQLiteWrapDriver|MySQLWrapDriver|PostgresWrapDriver|SQLServerWrapDriver|OracleWrapDriver|FirebirdWrapDriver */
        return $driver;
    }

    /**
     * Start counting reads for {@see self::assertNumReads()}; without it, they count from the test's start.
     */
    protected function captureReadQueries(): void
    {
        $this->context->queryLog()->markReads();
    }

    /**
     * Start counting writes for {@see self::assertNumWrites()}; without it, they count from the test's start.
     */
    protected function captureWriteQueries(): void
    {
        $this->context->queryLog()->markWrites();
    }

    #[AssertMethod]
    protected function assertNumReads(int $numReads): void
    {
        $queries = $this->context->queryLog()->readsSinceMark();
        Assert::same($queries, $numReads, "Number of read SQL queries do not match, expected {$numReads} got {$queries}.");
    }

    #[AssertMethod]
    protected function assertNumWrites(int $numWrites): void
    {
        $queries = $this->context->queryLog()->writesSinceMark();
        Assert::same($queries, $numWrites, "Number of write SQL queries do not match, expected {$numWrites} got {$queries}.");
    }

    protected function serverVersion(): string
    {
        return $this->context->serverVersion();
    }
}
