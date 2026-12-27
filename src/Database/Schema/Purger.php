<?php

declare(strict_types=1);

namespace Cycle\Testing\Database\Schema;

use Cycle\Database\Database;
use Cycle\Database\Driver\DriverInterface;
use Cycle\Database\Driver\Firebird\FirebirdDriver;
use Cycle\Database\Driver\HandlerInterface;
use Cycle\Database\Driver\MySQL\MySQLDriver;
use Cycle\Database\Driver\Oracle\OracleDriver;
use Cycle\Database\Driver\Postgres\PostgresDriver;
use Cycle\Database\Driver\SQLite\SQLiteDriver;
use Cycle\Database\Driver\SQLServer\SQLServerDriver;
use Cycle\Database\Exception\StatementException;

/**
 * Empties a database by dropping its tables.
 */
final class Purger
{
    /**
     * Every object a test can make, of the user's: Firebird has no `CASCADE` on DROP, and one left behind
     * stops the next test that makes it again, or the drop of what it depends on.
     *
     * The order follows what usually depends on what, the newest object of a kind first since it usually uses
     * older ones, and an object a DROP fails on is tried again in the next pass: a dependency, such as a function a
     * computed column calls, is checked only at commit, and the driver rolls a failed one back. A pass that drops
     * nothing ends the purge with what is left. A table this connection used stays in use until the
     * connection lets it go. Names keep their leading spaces and dots.
     */
    private const FIREBIRD_OBJECTS = <<<'SQL'
        SELECT TRIM("kind"), "name" FROM (
            SELECT 'TRIGGER' AS "kind", TRIM(TRAILING FROM "RDB$TRIGGER_NAME") AS "name", 1 AS "step", 0 AS "id"
            FROM "RDB$TRIGGERS" WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0
            UNION ALL
            SELECT 'VIEW', TRIM(TRAILING FROM "RDB$RELATION_NAME"), 2, "RDB$RELATION_ID" FROM "RDB$RELATIONS"
            WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0 AND "RDB$VIEW_BLR" IS NOT NULL
            UNION ALL
            SELECT 'PACKAGE', TRIM(TRAILING FROM "RDB$PACKAGE_NAME"), 3, 0
            FROM "RDB$PACKAGES" WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0
            UNION ALL
            SELECT 'PROCEDURE', TRIM(TRAILING FROM "RDB$PROCEDURE_NAME"), 4, "RDB$PROCEDURE_ID" FROM "RDB$PROCEDURES"
            WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0 AND "RDB$PACKAGE_NAME" IS NULL
            UNION ALL
            SELECT 'FUNCTION', TRIM(TRAILING FROM "RDB$FUNCTION_NAME"), 5, "RDB$FUNCTION_ID" FROM "RDB$FUNCTIONS"
            WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0 AND "RDB$PACKAGE_NAME" IS NULL
                AND COALESCE("RDB$LEGACY_FLAG", 0) = 0
            UNION ALL
            SELECT 'TABLE', TRIM(TRAILING FROM "RDB$RELATION_NAME"), 6, "RDB$RELATION_ID" FROM "RDB$RELATIONS"
            WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0 AND "RDB$VIEW_BLR" IS NULL
            UNION ALL
            SELECT 'DOMAIN', TRIM(TRAILING FROM "RDB$FIELD_NAME"), 7, 0 FROM "RDB$FIELDS"
            WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0 AND "RDB$FIELD_NAME" NOT STARTING WITH 'RDB$'
            UNION ALL
            SELECT 'SEQUENCE', TRIM(TRAILING FROM "RDB$GENERATOR_NAME"), 8, "RDB$GENERATOR_ID"
            FROM "RDB$GENERATORS" WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0
            UNION ALL
            SELECT 'EXCEPTION', TRIM(TRAILING FROM "RDB$EXCEPTION_NAME"), 9, 0
            FROM "RDB$EXCEPTIONS" WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0
            UNION ALL
            SELECT 'COLLATION', TRIM(TRAILING FROM "RDB$COLLATION_NAME"), 10, 0
            FROM "RDB$COLLATIONS" WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0
            UNION ALL
            SELECT 'ROLE', TRIM(TRAILING FROM "RDB$ROLE_NAME"), 11, 0 FROM "RDB$ROLES" WHERE COALESCE("RDB$SYSTEM_FLAG", 0) = 0
        ) AS "o"
        ORDER BY "step", "id" DESC
        SQL;

    /**
     * Drop every table of the database (tables outside its prefix stay).
     *
     * All foreign keys go first, so tables can then be dropped in any order.
     */
    public static function dropAll(Database $database): void
    {
        foreach ($database->getTables() as $table) {
            $schema = $table->getSchema();
            foreach ($schema->getForeignKeys() as $foreign) {
                $schema->dropForeignKey($foreign->getColumns());
            }

            $schema->save(HandlerInterface::DROP_FOREIGN_KEYS);
        }

        foreach ($database->getTables() as $table) {
            $schema = $table->getSchema();
            $schema->declareDropped();
            $schema->save();
        }
    }

    /**
     * Drop every table the connection lists, whatever its prefix.
     *
     * One query when there is nothing to drop (two on Firebird), a few when there is: no table is introspected,
     * unlike {@see self::dropAll()}, which reads every column, index and foreign key first.
     */
    public static function dropTables(DriverInterface $driver): void
    {
        # The schema handler resets this cache when it drops a table; the raw DROP below does not.
        $driver instanceof PostgresDriver and $driver->resetPrimaryKeys();
        $driver instanceof OracleDriver and $driver->resetPrimaryKeys();
        if ($driver instanceof FirebirdDriver) {
            self::dropFirebird($driver);
            return;
        }

        $tables = $driver->getSchemaHandler()->getTableNames();
        if ($tables === []) {
            return;
        }

        $list = \implode(', ', \array_map(static fn(string $t): string => self::quote($driver, $t), $tables));
        match (true) {
            $driver instanceof MySQLDriver => self::withoutChecks(
                $driver,
                'SET FOREIGN_KEY_CHECKS = 0',
                "DROP TABLE {$list}",
                'SET FOREIGN_KEY_CHECKS = 1',
            ),
            $driver instanceof PostgresDriver => $driver->execute("DROP TABLE {$list} CASCADE"),
            $driver instanceof SQLServerDriver => self::dropSqlServer($driver, $list),
            $driver instanceof OracleDriver => self::dropOracle($driver, $tables),
            $driver instanceof SQLiteDriver => self::withoutChecks(
                $driver,
                'PRAGMA foreign_keys = OFF',
                ...\array_map(static fn(string $t): string => 'DROP TABLE ' . self::quote($driver, $t), $tables),
                ...['PRAGMA foreign_keys = ON'],
            ),
            default => self::dropAll(new Database('purge', '', $driver)),
        };
    }

    /**
     * The first and last statements switch the checks off and back on, even when a drop fails.
     *
     * @param non-empty-string $off
     * @param non-empty-string ...$statements
     */
    private static function withoutChecks(DriverInterface $driver, string $off, string ...$statements): void
    {
        $on = \array_pop($statements);
        $driver->execute($off);
        try {
            foreach ($statements as $statement) {
                $driver->execute($statement);
            }
        } finally {
            $driver->execute($on);
        }
    }

    /**
     * SQL Server has no way to skip foreign key checks on DROP: the keys go first.
     */
    private static function dropSqlServer(DriverInterface $driver, string $list): void
    {
        /** @var list<array{string, string, string}> $keys */
        $keys = $driver->query(
            'SELECT OBJECT_SCHEMA_NAME(parent_object_id), OBJECT_NAME(parent_object_id), name FROM sys.foreign_keys',
        )->fetchAll(\PDO::FETCH_NUM);
        foreach ($keys as [$schema, $table, $key]) {
            $driver->execute(\sprintf(
                'ALTER TABLE %s DROP CONSTRAINT %s',
                self::quote($driver, "{$schema}.{$table}"),
                self::quote($driver, $key),
            ));
        }

        $driver->execute("DROP TABLE {$list}");
    }

    /**
     * Oracle drops one table per statement; PURGE keeps it out of the recycle bin.
     *
     * @param array<string> $tables
     */
    private static function dropOracle(DriverInterface $driver, array $tables): void
    {
        foreach ($tables as $table) {
            $driver->execute(\sprintf('DROP TABLE %s CASCADE CONSTRAINTS PURGE', self::quote($driver, $table)));
        }
    }

    /**
     * The foreign keys go first: two tables referencing each other could not be dropped otherwise.
     *
     * @throws \RuntimeException Some objects cannot be dropped, such as two procedures calling each other.
     */
    private static function dropFirebird(FirebirdDriver $driver): void
    {
        $driver->resetPrimaryKeys();
        $driver->releaseTables();

        # Firebird has no schemas before 6: a dot is part of the name, which the query compiler would split on.
        $quote = static fn(string $name): string => '"' . \str_replace('"', '""', $name) . '"';

        /** @var list<array{string, string}> $keys */
        $keys = $driver->query(
            'SELECT TRIM(TRAILING FROM "RDB$RELATION_NAME"), TRIM(TRAILING FROM "RDB$CONSTRAINT_NAME") '
            . 'FROM "RDB$RELATION_CONSTRAINTS" WHERE "RDB$CONSTRAINT_TYPE" = \'FOREIGN KEY\'',
        )->fetchAll(\PDO::FETCH_NUM);
        foreach ($keys as [$table, $key]) {
            $driver->execute(\sprintf('ALTER TABLE %s DROP CONSTRAINT %s', $quote($table), $quote($key)));
        }

        /** @var list<array{string, string}> $objects */
        $objects = $driver->query(self::FIREBIRD_OBJECTS)->fetchAll(\PDO::FETCH_NUM);
        $error = null;
        while ($objects !== []) {
            $left = [];
            foreach ($objects as [$kind, $name]) {
                try {
                    $driver->execute("DROP {$kind} " . $quote($name));
                } catch (StatementException $error) {
                    # A lost connection drops nothing: no reason to try the rest.
                    $error instanceof StatementException\ConnectionException and throw $error;
                    $left[] = [$kind, $name];
                }
            }

            if (\count($left) === \count($objects)) {
                # Every DROP of the pass failed, so the last one set the error.
                \assert($error instanceof StatementException);
                throw new \RuntimeException(\sprintf(
                    'Unable to drop %s: %s',
                    \implode(', ', \array_map(static fn(array $o): string => \implode(' ', $o), $left)),
                    $error->getMessage(),
                ), previous: $error);
            }

            $objects = $left;
        }
    }

    /**
     * `schema.table` quoted part by part: the driver's own quoting treats the dot as part of the name.
     */
    private static function quote(DriverInterface $driver, string $name): string
    {
        $compiler = $driver->getQueryCompiler();

        return \implode('.', \array_map($compiler->quoteIdentifier(...), \explode('.', $name)));
    }
}
