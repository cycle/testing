<?php

declare(strict_types=1);

namespace Cycle\Testing\Database\Mock;

use Cycle\Database\Driver\Oracle\OracleDriver;

class OracleWrapDriver extends OracleDriver implements WrapDriverInterface
{
    use WrapDriverTrait;
}
