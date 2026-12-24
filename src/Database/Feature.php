<?php

declare(strict_types=1);

namespace Cycle\Testing\Database;

/**
 * A capability that differs between drivers; gate a test on it with {@see Driver::supports()}.
 */
enum Feature
{
    /**
     * `INSERT … RETURNING` (SQLServer: `OUTPUT`; Oracle: `RETURNING … INTO`, single-row inserts only).
     */
    case Returning;
    case FullJoin;

    /**
     * `SELECT … FOR UPDATE` (SQLServer: `WITH (UPDLOCK)`).
     */
    case ForUpdate;

    /**
     * Several schemas in one database (`schema.table`).
     */
    case Schemas;

    /**
     * DDL inside a transaction is rolled back with it; MySQL, MariaDB, SQLServer and Oracle commit DDL implicitly.
     */
    case TransactionalDdl;

    /**
     * @return non-empty-list<Driver>
     */
    public function drivers(): array
    {
        return match ($this) {
            self::Returning => [Driver::SQLite, Driver::Postgres, Driver::SQLServer, Driver::Oracle],
            self::FullJoin => [Driver::Postgres, Driver::SQLServer, Driver::Oracle],
            self::Schemas => [Driver::Postgres, Driver::SQLServer],
            self::ForUpdate => [Driver::MySQL, Driver::MariaDB, Driver::Postgres, Driver::SQLServer, Driver::Oracle],
            self::TransactionalDdl => [Driver::SQLite, Driver::Postgres],
        };
    }
}
