<?php

declare(strict_types=1);

namespace Cycle\Testing\Database;

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * PSR-3 logger attached to every pooled driver: counts and records the executed queries.
 *
 * A message counts as a query only when its context carries `elapsed`, which the driver adds for executed
 * statements and not for transaction notices. `INSERT`, `UPDATE`, `DELETE` and `MERGE` (an upsert on SQLServer
 * and Oracle, a per-row upsert on Firebird) are writes; everything else is a read, except the catalog introspection
 * that the Postgres, Oracle and Firebird drivers run on their own.
 *
 * Messages are forwarded to {@see self::forwardTo()}: the harness sends queries to `query.sql/ct` and the
 * driver's notices (transactions, savepoints, insert IDs) to `query.sql/nt`, which attach them to the running
 * test's report. Queries run inside {@see self::asNotices()} go out as notices too. Notices below `warning`
 * are forwarded as `debug`.
 */
final class QueryLog extends AbstractLogger
{
    /** Lowercase markers of the catalog queries the Postgres, Oracle and Firebird drivers run on their own. */
    private const INTROSPECTION = [
        'tc.constraint_name', 'pg_indexes', 'pg_constraint', 'information_schema', 'pg_class',
        '"user_tables"', '"user_tab_columns"', '"user_indexes"', '"user_constraints"',
        '"rdb$relations"', '"rdb$relation_fields"', '"rdb$indices"', '"rdb$relation_constraints"',
    ];

    private int $reads = 0;
    private int $writes = 0;
    private int $readMark = 0;
    private int $writeMark = 0;

    /** @var list<string> */
    private array $queries = [];

    private ?LoggerInterface $forwardQueries = null;
    private ?LoggerInterface $forwardNotices = null;

    /** Depth of the {@see self::asNotices()} calls in progress. */
    private int $notices = 0;

    /**
     * @param LoggerInterface|null $notices Receives the messages without `elapsed`; `$queries` does when null.
     */
    public function forwardTo(?LoggerInterface $queries, ?LoggerInterface $notices = null): void
    {
        $this->forwardQueries = $queries;
        $this->forwardNotices = $notices ?? $queries;
    }

    /**
     * Run the callback with its queries forwarded as notices: the harness's own setup and cleanup.
     *
     * The queries are still counted and recorded.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function asNotices(callable $callback): mixed
    {
        ++$this->notices;
        try {
            return $callback();
        } finally {
            --$this->notices;
        }
    }

    #[\Override]
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $message = (string) $message;
        // A cached statement can run within one microtime() tick, so `elapsed` may be 0.0.
        if (!\array_key_exists('elapsed', $context)) {
            $this->forwardNotices?->log(self::isSevere($level) ? $level : LogLevel::DEBUG, $message, $context);

            return;
        }

        $this->notices > 0
            ? $this->forwardNotices?->log(self::isSevere($level) ? $level : LogLevel::DEBUG, $message, $context)
            : $this->forwardQueries?->log($level, $message, $context);

        $sql = \strtolower(\ltrim($message));
        if (\preg_match('/^(insert|update|delete|merge)\b/', $sql) === 1) {
            ++$this->writes;
        } elseif (self::isIntrospection($sql)) {
            return;
        } else {
            ++$this->reads;
        }

        $this->queries[] = $message;
    }

    public function countReads(): int
    {
        return $this->reads;
    }

    public function countWrites(): int
    {
        return $this->writes;
    }

    /**
     * @return list<string> Counted queries since the last {@see self::reset()}, in order.
     */
    public function queries(): array
    {
        return $this->queries;
    }

    /**
     * Start counting reads afresh for {@see self::readsSinceMark()}; the totals keep running.
     */
    public function markReads(): void
    {
        $this->readMark = $this->reads;
    }

    /**
     * Start counting writes afresh for {@see self::writesSinceMark()}; the totals keep running.
     */
    public function markWrites(): void
    {
        $this->writeMark = $this->writes;
    }

    /**
     * Reads since {@see self::markReads()}, or since the last {@see self::reset()} when not marked since.
     */
    public function readsSinceMark(): int
    {
        return $this->reads - $this->readMark;
    }

    /**
     * Writes since {@see self::markWrites()}, or since the last {@see self::reset()} when not marked since.
     */
    public function writesSinceMark(): int
    {
        return $this->writes - $this->writeMark;
    }

    /**
     * Zero the counters, the marks and the recorded queries; the harness does it after every test.
     */
    public function reset(): void
    {
        $this->reads = 0;
        $this->writes = 0;
        $this->readMark = 0;
        $this->writeMark = 0;
        $this->queries = [];
    }

    /**
     * Run the callback and report the queries it executed.
     *
     * @template T
     * @param callable(): T $callback
     * @return array{result: T, reads: int, writes: int, queries: list<string>}
     */
    public function capture(callable $callback): array
    {
        $reads = $this->reads;
        $writes = $this->writes;
        $offset = \count($this->queries);

        $result = $callback();

        return [
            'result' => $result,
            'reads' => $this->reads - $reads,
            'writes' => $this->writes - $writes,
            'queries' => \array_slice($this->queries, $offset),
        ];
    }

    private static function isSevere(mixed $level): bool
    {
        return \in_array($level, [
            LogLevel::EMERGENCY,
            LogLevel::ALERT,
            LogLevel::CRITICAL,
            LogLevel::ERROR,
            LogLevel::WARNING,
        ], true);
    }

    private static function isIntrospection(string $sql): bool
    {
        foreach (self::INTROSPECTION as $marker) {
            if (\str_contains($sql, $marker)) {
                return true;
            }
        }

        return false;
    }
}
