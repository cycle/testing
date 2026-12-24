<?php

declare(strict_types=1);

namespace Cycle\Testing\Tests\Feature\MySQL;

use Cycle\Testing\Database\DatabaseTestCase;
use Cycle\Testing\Database\Driver;
use Testo\Assert;
use Testo\Test;

/**
 * The MySQL suites must not reach the MariaDB server, which speaks the same protocol.
 */
#[Test]
final class MysqlFolderTest extends DatabaseTestCase
{
    public function runsOnMysqlOnly(): void
    {
        Assert::same($this->driver, Driver::MySQL);
    }

    public function connectsToAMysqlServer(): void
    {
        Assert::string($this->serverVersion())->notContains('MariaDB');
    }
}
