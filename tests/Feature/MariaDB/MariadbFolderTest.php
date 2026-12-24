<?php

declare(strict_types=1);

namespace Cycle\Testing\Tests\Feature\MariaDB;

use Cycle\Testing\Database\DatabaseTestCase;
use Cycle\Testing\Database\Driver;
use Testo\Assert;
use Testo\Test;

/**
 * The MariaDB suites run the MySQL driver, so only the server tells them from the MySQL ones.
 */
#[Test]
final class MariadbFolderTest extends DatabaseTestCase
{
    public function runsOnMariadbOnly(): void
    {
        Assert::same($this->driver, Driver::MariaDB);
    }

    public function connectsToAMariadbServer(): void
    {
        Assert::string($this->serverVersion())->contains('MariaDB');
    }
}
