<?php

declare(strict_types=1);

namespace Cycle\Testing\Database;

/**
 * A capability that differs between drivers; gate a test on it with {@see Driver::supports()}.
 */
enum Feature
{
    /**
     * `INSERT … RETURNING` (SQLServer: `OUTPUT`; Oracle: `RETURNING … INTO`, single-row inserts only; Firebird:
     * not in an upsert, and a multi-row insert returns the first row).
     */
    case Returning;
    case FullJoin;

    /**
     * `SELECT … FOR UPDATE` (SQLServer: `WITH (UPDLOCK)`; Firebird: `FOR UPDATE WITH LOCK`, over a single table and
     * without aggregates).
     */
    case ForUpdate;

    /**
     * Several schemas in one database (`schema.table`).
     */
    case Schemas;

    /**
     * DDL inside a transaction is rolled back with it; MySQL, MariaDB, SQLServer and Oracle commit DDL implicitly.
     * Firebird rolls DDL back too, but a table made in a transaction takes no rows until it commits, so it is not
     * listed.
     */
    case TransactionalDdl;

    /**
     * @return non-empty-list<Driver>
     */
    public function drivers(): array
    {
        return match ($this) {
            self::Returning => [Driver::SQLite, Driver::Postgres, Driver::SQLServer, Driver::Oracle, Driver::Firebird],
            self::FullJoin => [Driver::Postgres, Driver::SQLServer, Driver::Oracle, Driver::Firebird],
            self::Schemas => [Driver::Postgres, Driver::SQLServer],
            self::ForUpdate => [
                Driver::MySQL, Driver::MariaDB, Driver::Postgres, Driver::SQLServer, Driver::Oracle, Driver::Firebird,
            ],
            self::TransactionalDdl => [Driver::SQLite, Driver::Postgres],
        };
    }
}
