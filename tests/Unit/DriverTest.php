<?php

declare(strict_types=1);

namespace Cycle\Testing\Tests\Unit;

use Cycle\Database\Config\FirebirdDriverConfig;
use Cycle\Database\Config\MySQLDriverConfig;
use Cycle\Database\Config\OracleDriverConfig;
use Cycle\Database\Config\Postgres\TcpConnectionConfig as PostgresConnection;
use Cycle\Database\Config\SQLite\FileConnectionConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLServer\TcpConnectionConfig as SQLServerConnection;
use Cycle\Testing\Database\Driver;
use Cycle\Testing\Database\Env;
use Cycle\Testing\Database\Feature;
use Cycle\Testing\Database\Mock\FirebirdWrapDriver;
use Cycle\Testing\Database\Mock\MySQLWrapDriver;
use Cycle\Testing\Database\Mock\OracleWrapDriver;
use Cycle\Testing\Database\Mock\PostgresWrapDriver;
use Cycle\Testing\Database\Mock\SQLiteWrapDriver;
use Cycle\Testing\Database\Mock\SQLServerWrapDriver;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class DriverTest
{
    public function pickPrefersOwnVariant(): void
    {
        Assert::same(Driver::SQLServer->pick(default: 'LIMIT', sqlserver: 'TOP'), 'TOP');
        Assert::same(Driver::MySQL->pick(default: 'LIMIT', sqlserver: 'TOP'), 'LIMIT');
    }

    public function mariadbFallsBackToTheMysqlVariant(): void
    {
        Assert::same(Driver::MariaDB->pick(default: 'A', mysql: 'B'), 'B');
        Assert::same(Driver::MariaDB->pick(default: 'A', mysql: 'B', mariadb: 'C'), 'C');
        Assert::same(Driver::MariaDB->pick(default: 'A', postgres: 'B'), 'A');
        Assert::same(Driver::Postgres->pick(default: 'A', mysql: 'B'), 'A');
    }

    public function pickWithoutVariantThrows(): never
    {
        Expect::exception(\LogicException::class);
        Driver::MySQL->pick(postgres: 'x');
    }

    public function pickRejectsUnknownKeys(): never
    {
        Expect::exception(\InvalidArgumentException::class);
        Driver::MySQL->pick(mssql: 'x');
    }

    public function quotesLikeCompilers(): void
    {
        Assert::same(Driver::MySQL->quote('t'), '`t`');
        Assert::same(Driver::MariaDB->quote('t'), '`t`');
        Assert::same(Driver::SQLServer->quote('t'), '[t]');
        Assert::same(Driver::Postgres->quote('t'), '"t"');
        Assert::same(Driver::Oracle->quote('t'), '"t"');
        Assert::same(Driver::Firebird->quote('t'), '"t"');
    }

    public function namesSuiteAndFolder(): void
    {
        Assert::same(Driver::Postgres->suiteName('Feature'), 'Feature/Postgres');
        Assert::same(Driver::SQLServer->folder(), 'SQLServer');
        Assert::same(Driver::MariaDB->suiteName('Feature'), 'Feature/MariaDB');
    }

    public function supportsFeatures(): void
    {
        Assert::true(Driver::Postgres->supports(Feature::Returning));
        Assert::false(Driver::MySQL->supports(Feature::Returning));
        Assert::false(Driver::MySQL->supports(Feature::TransactionalDdl));
    }

    public function featureMatrix(): void
    {
        $matrix = [];
        foreach (Feature::cases() as $feature) {
            $matrix[$feature->name] = \array_column($feature->drivers(), 'value');
        }

        Assert::same($matrix, [
            'Returning' => ['sqlite', 'postgres', 'sqlserver', 'oracle', 'firebird'],
            'FullJoin' => ['postgres', 'sqlserver', 'oracle', 'firebird'],
            'ForUpdate' => ['mysql', 'mariadb', 'postgres', 'sqlserver', 'oracle', 'firebird'],
            'Schemas' => ['postgres', 'sqlserver'],
            'TransactionalDdl' => ['sqlite', 'postgres'],
        ]);
    }

    public function everyDriverHasItsConfigAndWrapDriver(): void
    {
        $env = Env::load();

        Assert::instanceOf(Driver::Postgres->config($env)->connection, PostgresConnection::class);
        Assert::instanceOf(Driver::SQLServer->config($env)->connection, SQLServerConnection::class);
        Assert::same(Driver::SQLite->wrapDriverClass(), SQLiteWrapDriver::class);
        Assert::same(Driver::MySQL->wrapDriverClass(), MySQLWrapDriver::class);
        Assert::same(Driver::MariaDB->wrapDriverClass(), MySQLWrapDriver::class);
        Assert::same(Driver::Postgres->wrapDriverClass(), PostgresWrapDriver::class);
        Assert::same(Driver::SQLServer->wrapDriverClass(), SQLServerWrapDriver::class);
        Assert::same(Driver::Oracle->wrapDriverClass(), OracleWrapDriver::class);
        Assert::same(Driver::Firebird->wrapDriverClass(), FirebirdWrapDriver::class);
    }

    public function serverConnectionsTimeOutQuickly(): void
    {
        $options = Driver::MySQL->config(Env::load())->connection->getOptions();

        Assert::same($options[\PDO::ATTR_TIMEOUT], (string) Driver::CONNECT_TIMEOUT);
    }

    public function configReadsEnv(): void
    {
        $env = new Env(['DB_MYSQL_HOST' => 'db', 'DB_MYSQL_PORT' => '3333', 'DB_MYSQL_DATABASE' => 'x', 'DB_MYSQL_USER' => 'u', 'DB_MYSQL_PASSWORD' => 'p']);
        $config = Driver::MySQL->config($env, MySQLWrapDriver::class);

        Assert::instanceOf($config, MySQLDriverConfig::class);
        Assert::same($config->driver, MySQLWrapDriver::class);
        Assert::string($config->connection->getDsn())->contains('host=db');
        Assert::true($config->options['logInterpolatedQueries']);
    }

    public function mariadbConfigReadsItsOwnEnv(): void
    {
        $env = (new Env())->with([
            'DB_MYSQL_HOST' => 'mysql-host',
            'DB_MARIADB_HOST' => 'maria-host',
            'DB_MARIADB_PORT' => '3307',
            'DB_MARIADB_DATABASE' => 'm',
            'DB_MYSQL_USER' => 'mysql-user',
            'DB_MARIADB_USER' => 'maria-user',
            'DB_MARIADB_PASSWORD' => 'maria-pass',
        ]);

        $config = Driver::MariaDB->config($env);

        Assert::instanceOf($config, MySQLDriverConfig::class);
        Assert::string($config->connection->getDsn())->contains('host=maria-host')->contains('port=3307')->contains('dbname=m');
        Assert::same($config->connection->getUsername(), 'maria-user');
        Assert::same($config->connection->getPassword(), 'maria-pass');
        Assert::same($config->connection->getOptions()[\PDO::ATTR_TIMEOUT], (string) Driver::CONNECT_TIMEOUT);
    }

    public function oracleConfigReadsEnv(): void
    {
        $env = (new Env())->with([
            'DB_ORACLE_DATABASE' => 'FREE',
            'DB_ORACLE_HOST' => 'db',
            'DB_ORACLE_PORT' => '1522',
            'DB_ORACLE_USER' => 'u',
            'DB_ORACLE_PASSWORD' => 'p',
        ]);
        if (!\class_exists(OracleDriverConfig::class)) {
            # cycle/database ships its Oracle driver after this package's release.
            Expect::exception(\LogicException::class)->withMessage(
                'The Oracle driver needs a cycle/database release that ships it.',
            );
        }

        $config = Driver::Oracle->config($env);

        Assert::instanceOf($config, OracleDriverConfig::class);
        Assert::string($config->connection->getDsn())->contains('//db:1522/FREE');
    }

    public function firebirdConfigReadsEnv(): void
    {
        $env = (new Env())->with([
            'DB_FIREBIRD_DATABASE' => '/data/app.fdb',
            'DB_FIREBIRD_HOST' => 'db',
            'DB_FIREBIRD_PORT' => '3051',
            'DB_FIREBIRD_USER' => 'u',
            'DB_FIREBIRD_PASSWORD' => 'p',
        ]);
        if (!\class_exists(FirebirdDriverConfig::class)) {
            # cycle/database ships its Firebird driver after this package's release.
            Expect::exception(\LogicException::class)->withMessage(
                'The Firebird driver needs a cycle/database release that ships it.',
            );
        }

        $config = Driver::Firebird->config($env);

        Assert::instanceOf($config, FirebirdDriverConfig::class);
        Assert::string($config->connection->getDsn())->contains('dbname=db/3051:/data/app.fdb');
    }

    public function sqliteFileIsOptional(): void
    {
        Assert::instanceOf(Driver::SQLite->config(new Env())->connection, MemoryConnectionConfig::class);
        Assert::instanceOf(
            Driver::SQLite->config((new Env())->with(['DB_SQLITE_FILE' => 'runtime/test.db']))->connection,
            FileConnectionConfig::class,
        );
    }
}
