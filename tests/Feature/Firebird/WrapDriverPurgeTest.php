<?php

declare(strict_types=1);

namespace Cycle\Testing\Tests\Feature\Firebird;

use Cycle\Testing\Database\Attribute\WrapDriver;
use Cycle\Testing\Database\DatabaseTestCase;
use Testo\Assert;
use Testo\Test;

/**
 * The test reads a table on the wrap connection and the purge drops it from the plain one. The tests run in
 * declaration order.
 */
#[Test]
#[WrapDriver]
final class WrapDriverPurgeTest extends DatabaseTestCase
{
    public function readsATableOnTheWrapConnection(): void
    {
        $this->makeTable('item', ['id' => 'primary']);

        Assert::same($this->database->table('item')->count(), 0);
    }

    public function startsWithoutTheTable(): void
    {
        Assert::same($this->database->getTables(), []);
    }
}
