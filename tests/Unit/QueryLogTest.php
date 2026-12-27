<?php

declare(strict_types=1);

namespace Cycle\Testing\Tests\Unit;

use Cycle\Testing\Database\Assert\QueryAssert;
use Cycle\Testing\Database\Memory;
use Cycle\Testing\Database\QueryLog;
use Psr\Log\AbstractLogger;
use Testo\Assert;
use Testo\Test;

#[Test]
final class QueryLogTest
{
    public function countsOnlyExecutedQueries(): void
    {
        $log = new QueryLog();
        $log->info('Begin transaction');
        $log->info('INSERT INTO t VALUES (1)', ['elapsed' => 0.1]);
        $log->info('  update t SET a = 1', ['elapsed' => 0.1]);
        $log->info('MERGE INTO "t" USING (SELECT 1 FROM DUAL) "s" ON (1 = 1)', ['elapsed' => 0.1]);
        $log->info("SELECT * FROM t WHERE s = 'update'", ['elapsed' => 0.1]);
        $log->info('SELECT * FROM information_schema.tables', ['elapsed' => 0.1]);

        Assert::same($log->countWrites(), 3);
        Assert::same($log->countReads(), 1);
        Assert::count($log->queries(), 4);

        $log->reset();
        Assert::same($log->countReads() + $log->countWrites(), 0);
    }

    public function queryFasterThanTheClockCounts(): void
    {
        $log = new QueryLog();
        $log->info('SELECT * FROM t', ['elapsed' => 0.0]);
        $log->info('INSERT INTO t VALUES (1)', ['elapsed' => 0.0]);

        Assert::same([$log->countReads(), $log->countWrites()], [1, 1]);
    }

    public function marksCountFromThemOn(): void
    {
        $log = new QueryLog();
        $log->info('SELECT 1', ['elapsed' => 0.1]);
        $log->info('DELETE FROM t', ['elapsed' => 0.1]);
        Assert::same([$log->readsSinceMark(), $log->writesSinceMark()], [1, 1]);

        $log->markReads();
        $log->markWrites();
        $log->info('SELECT 2', ['elapsed' => 0.1]);
        Assert::same([$log->readsSinceMark(), $log->writesSinceMark()], [1, 0]);
        Assert::same($log->countReads(), 2);

        $log->reset();
        $log->info('UPDATE t SET a = 1', ['elapsed' => 0.1]);
        Assert::same([$log->readsSinceMark(), $log->writesSinceMark()], [0, 1]);
    }

    public function captureReportsTheDifference(): void
    {
        $log = new QueryLog();
        $log->info('SELECT 1', ['elapsed' => 0.1]);

        $run = $log->capture(static function () use ($log): string {
            $log->info('DELETE FROM t', ['elapsed' => 0.1]);

            return 'done';
        });

        Assert::same($run['result'], 'done');
        Assert::same([$run['reads'], $run['writes']], [0, 1]);
        Assert::same($run['queries'], ['DELETE FROM t']);
    }

    public function forwardsEveryMessageAsALine(): void
    {
        $forward = new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->lines[] = (string) $message;
            }
        };
        $log = new QueryLog();
        $log->forwardTo($forward);

        $log->info(new class implements \Stringable {
            public function __toString(): string
            {
                return 'SELECT 1';
            }
        }, ['elapsed' => 0.1]);
        $log->info('Begin transaction');

        Assert::same($forward->lines, ['SELECT 1', 'Begin transaction']);
        Assert::same($log->queries(), ['SELECT 1']);
    }

    public function forwardsNoticesSeparatelyAsDebugUnlessSevere(): void
    {
        $queries = self::recorder();
        $notices = self::recorder();
        $log = new QueryLog();
        $log->forwardTo($queries, $notices);

        $log->info('SELECT 1', ['elapsed' => 0.1]);
        $log->error('SELECT broken', ['elapsed' => 0.1]);
        $log->info('Begin transaction');
        $log->warning('Transaction level is already 0');
        $log->alert('syntax error');

        Assert::same($queries->lines, ['info: SELECT 1', 'error: SELECT broken']);
        Assert::same($notices->lines, [
            'debug: Begin transaction',
            'warning: Transaction level is already 0',
            'alert: syntax error',
        ]);
    }

    public function forwardsQueriesInsideAsNoticesAsNoticesAndStillCountsThem(): void
    {
        $queries = self::recorder();
        $notices = self::recorder();
        $log = new QueryLog();
        $log->forwardTo($queries, $notices);

        $result = $log->asNotices(static function () use ($log): string {
            $log->info('CREATE TABLE t (id INT)', ['elapsed' => 0.1]);
            $log->error('DROP TABLE missing', ['elapsed' => 0.1]);

            return 'done';
        });
        $log->info('SELECT 1', ['elapsed' => 0.1]);

        Assert::same($result, 'done');
        Assert::same($notices->lines, ['debug: CREATE TABLE t (id INT)', 'error: DROP TABLE missing']);
        Assert::same($queries->lines, ['info: SELECT 1']);
        Assert::same($log->queries(), ['CREATE TABLE t (id INT)', 'DROP TABLE missing', 'SELECT 1']);
    }

    public function asNoticesEndsWhenTheCallbackThrows(): void
    {
        $queries = self::recorder();
        $log = new QueryLog();
        $log->forwardTo($queries, self::recorder());

        try {
            $log->asNotices(static fn() => throw new \RuntimeException('boom'));
        } catch (\RuntimeException) {
        }
        $log->info('SELECT 1', ['elapsed' => 0.1]);

        Assert::same($queries->lines, ['info: SELECT 1']);
    }

    public function postgresCatalogQueriesAreNotCounted(): void
    {
        $log = new QueryLog();
        foreach (['tc.constraint_name', 'pg_indexes', 'pg_constraint', 'information_schema', 'pg_class'] as $marker) {
            $log->info("SELECT {$marker} FROM x", ['elapsed' => 0.1]);
        }

        Assert::same($log->countReads(), 0);
    }

    public function oracleDictionaryQueriesAreNotCounted(): void
    {
        $log = new QueryLog();
        foreach (['USER_TABLES', 'USER_TAB_COLUMNS', 'USER_INDEXES', 'USER_CONSTRAINTS'] as $view) {
            $log->info("SELECT COUNT(*) FROM \"{$view}\" WHERE \"TABLE_NAME\" = 'users'", ['elapsed' => 0.1]);
        }
        $log->info('SELECT * FROM "user_tables_archive"', ['elapsed' => 0.1]);

        Assert::same($log->countReads(), 1);
    }

    public function firebirdSystemTableQueriesAreNotCounted(): void
    {
        $log = new QueryLog();
        foreach (['RDB$RELATIONS', 'RDB$RELATION_FIELDS', 'RDB$INDICES', 'RDB$RELATION_CONSTRAINTS'] as $table) {
            $log->info("SELECT COUNT(*) FROM \"{$table}\" WHERE \"RDB\$RELATION_NAME\" = 'users'", ['elapsed' => 0.1]);
        }
        $log->info('SELECT 1 FROM RDB$DATABASE', ['elapsed' => 0.1]);

        Assert::same($log->countReads(), 1);
    }

    public function queryAssertOnRealDriver(): void
    {
        $log = new QueryLog();
        $db = Memory::manager(log: $log)->database();
        $db->execute('CREATE TABLE t (id INTEGER)');

        QueryAssert::writes(1, static fn() => $db->insert('t')->values(['id' => 1])->run(), $log);
        $count = QueryAssert::reads(1, static fn(): int => $db->table('t')->count(), $log);

        Assert::same($count, 1);
    }

    private static function recorder(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->lines[] = "{$level}: {$message}";
            }
        };
    }
}
