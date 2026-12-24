<?php

declare(strict_types=1);

namespace Cycle\Testing\Tests\Unit;

use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\Driver\SQLite\SQLiteCompiler;
use Cycle\Database\Driver\SQLite\SQLiteHandler;
use Cycle\Database\Injection\Fragment;
use Cycle\Database\Query\QueryBuilder;
use Cycle\Testing\Database\Assert\SqlAssert;
use Cycle\Testing\Database\ConnectionPool;
use Cycle\Testing\Database\Driver;
use Cycle\Testing\Database\Internal\Current;
use Cycle\Testing\Database\Memory;
use Cycle\Testing\Database\Mock\StubDriver;
use Testo\Assert;
use Testo\Assert\State\Assertion\AssertionException;
use Testo\Expect;
use Testo\Test;

#[Test]
final class SqlAssertTest
{
    public function placeholdersBecomeDriverQuotes(): void
    {
        SqlAssert::same('SELECT `a` FROM `t`', 'SELECT {a}  FROM {t}', Driver::MySQL);
        SqlAssert::same("SELECT [a]\nFROM [t]", 'SELECT {a} FROM {t}', Driver::SQLServer);
    }

    public function oracleIgnoresTheAsBeforeAQuotedAlias(): void
    {
        $expected = 'SELECT {u}.{id} AS {key} FROM {users} AS {u} JOIN (SELECT 1) AS {s} ON 1 = 1';

        SqlAssert::same('SELECT "u"."id" "key" FROM "users" "u" JOIN (SELECT 1) "s" ON 1 = 1', $expected, Driver::Oracle);
        SqlAssert::same('SELECT "u"."id" as "key" FROM "users" "u" JOIN (SELECT 1)"s" ON 1 = 1', $expected, Driver::Oracle);
    }

    public function oracleConnectionIgnoresTheAs(): void
    {
        $oracle = new class extends StubDriver {
            public function __construct()
            {
                parent::__construct(
                    new SQLiteDriverConfig(),
                    new SQLiteHandler(),
                    new SQLiteCompiler('""'),
                    QueryBuilder::defaultBuilder(),
                );
            }

            #[\Override]
            public function getType(): string
            {
                return 'Oracle';
            }
        };

        SqlAssert::same('SELECT * FROM "users" "u"', 'SELECT * FROM {users} AS {u}', $oracle);
    }

    public function oracleSuiteIgnoresTheAsWithoutAGivenDriver(): void
    {
        $outer = Current::$pool;
        Current::$pool = new ConnectionPool(Driver::Oracle);
        try {
            SqlAssert::same('SELECT * FROM "users" "u"', 'SELECT * FROM {users} AS {u}');
        } finally {
            Current::$pool = $outer;
        }
    }

    public function otherDriversKeepTheAs(): never
    {
        Expect::exception(AssertionException::class);

        SqlAssert::same('SELECT * FROM "users" "u"', 'SELECT * FROM {users} AS {u}', Driver::Postgres);
    }

    public function oracleKeepsAsBeforeAnUnquotedWord(): never
    {
        Expect::exception(AssertionException::class);

        SqlAssert::same('SELECT "id" FROM "t" ORDER BY "id" ASC', 'SELECT {id} FROM {t} ORDER BY {id} C', Driver::Oracle);
    }

    public function oracleKeepsAsAfterAnUnquotedWord(): never
    {
        Expect::exception(AssertionException::class);

        SqlAssert::same('SELECT 1 AS "x"', 'SELECT 1 {x}', Driver::Oracle);
    }

    public function withoutDriverQuotesAreIgnored(): void
    {
        SqlAssert::same('SELECT "a" FROM "t"', 'SELECT {a} FROM [t]');
    }

    public function mismatchFails(): void
    {
        try {
            SqlAssert::same('SELECT "a" FROM "t"', 'SELECT {b} FROM {t}', Driver::Postgres);
        } catch (\Throwable $e) {
            Assert::string($e->getMessage())->contains('SELECT');

            return;
        }

        Assert::fail('No failure for different SQL.');
    }

    public function fragmentIsComparedAsSql(): void
    {
        SqlAssert::same(new Fragment('SELECT "a"'), 'SELECT {a}', Driver::SQLite);
    }

    public function withoutDriverOtherSqlFails(): never
    {
        Expect::exception(AssertionException::class)->withMessageContaining('SELECTa');

        SqlAssert::same('SELECT a', 'SELECT b');
    }

    public function givenDriverDecidesTheQuotes(): never
    {
        Expect::exception(AssertionException::class)->withMessageContaining('SELECT`a`');

        SqlAssert::same('SELECT "a"', 'SELECT {a}', Driver::MySQL);
    }

    public function givenConnectionDecidesTheQuotes(): never
    {
        Expect::exception(AssertionException::class)->withMessageContaining('SELECT`a`');

        SqlAssert::same('SELECT `a`', 'SELECT {a}', Memory::database()->getDriver());
    }

    public function otherParametersFail(): never
    {
        $query = Memory::database()->select('id')->from('users')->where('id', 7);

        Expect::exception(AssertionException::class);

        SqlAssert::sameParameters($query, [8]);
    }

    public function sqlWithParametersChecksTheSql(): never
    {
        $query = Memory::database()->select('id')->from('users')->where('id', 7);

        Expect::exception(AssertionException::class)->withMessageContaining('name');

        SqlAssert::sameWithParameters($query, 'SELECT {name} FROM {users} WHERE {id} = ?', [7], Driver::SQLite);
    }

    public function sqlWithParametersChecksTheParameters(): never
    {
        $query = Memory::database()->select('id')->from('users')->where('id', 7);

        Expect::exception(AssertionException::class);

        SqlAssert::sameWithParameters($query, 'SELECT {id} FROM {users} WHERE {id} = ?', [8], Driver::SQLite);
    }

    public function queryAndParameters(): void
    {
        $query = Memory::database()->select('id')->from('users')->where('id', 7);

        SqlAssert::sameWithParameters($query, 'SELECT {id} FROM {users} WHERE {id} = ?', [7], Driver::SQLite);
        SqlAssert::same($query, 'SELECT {id} FROM {users} WHERE {id} = ?', Memory::database()->getDriver());
    }
}
