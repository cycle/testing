<?php

declare(strict_types=1);

namespace Cycle\Testing\Database\Schema;

use Cycle\Database\Database;
use Cycle\Database\ForeignKeyInterface;

/**
 * {@see TableBuilder} over the `default` database of the using class.
 */
trait TableTrait
{
    /**
     * @see TableBuilder::makeTable()
     *
     * @param non-empty-string $table
     * @param array<non-empty-string, non-empty-string> $columns
     * @param array<non-empty-string|int, array{table: non-empty-string, column: string|list<string>, from?: string|list<string>, onDelete?: non-empty-string, onUpdate?: non-empty-string}> $fk
     * @param list<non-empty-string>|null $pk
     * @param array<non-empty-string, mixed> $defaults
     */
    protected function makeTable(
        string $table,
        array $columns,
        array $fk = [],
        ?array $pk = null,
        array $defaults = [],
    ): void {
        (new TableBuilder($this->getDatabase()))->makeTable($table, $columns, $fk, $pk, $defaults);
    }

    /**
     * @param non-empty-string $from
     * @param non-empty-string|list<non-empty-string> $fromKey
     * @param non-empty-string $to
     * @param non-empty-string|list<non-empty-string> $toColumn
     * @param non-empty-string $onDelete
     * @param non-empty-string $onUpdate
     */
    protected function makeFK(
        string $from,
        string|array $fromKey,
        string $to,
        string|array $toColumn,
        string $onDelete = ForeignKeyInterface::CASCADE,
        string $onUpdate = ForeignKeyInterface::CASCADE,
    ): void {
        (new TableBuilder($this->getDatabase()))->makeFK($from, $fromKey, $to, $toColumn, $onDelete, $onUpdate);
    }

    /**
     * @param non-empty-string $from
     * @param list<non-empty-string> $fromKeys
     * @param non-empty-string $to
     * @param list<non-empty-string> $toColumns
     * @param non-empty-string $onDelete
     * @param non-empty-string $onUpdate
     */
    protected function makeCompositeFK(
        string $from,
        array $fromKeys,
        string $to,
        array $toColumns,
        string $onDelete = ForeignKeyInterface::CASCADE,
        string $onUpdate = ForeignKeyInterface::CASCADE,
    ): void {
        (new TableBuilder($this->getDatabase()))->makeCompositeFK($from, $fromKeys, $to, $toColumns, $onDelete, $onUpdate);
    }

    /**
     * @param non-empty-string $table
     * @param list<non-empty-string> $columns
     */
    protected function makeIndex(string $table, array $columns, bool $unique = false): void
    {
        (new TableBuilder($this->getDatabase()))->makeIndex($table, $columns, $unique);
    }

    abstract protected function getDatabase(): Database;
}
