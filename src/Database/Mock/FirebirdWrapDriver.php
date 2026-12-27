<?php

declare(strict_types=1);

namespace Cycle\Testing\Database\Mock;

use Cycle\Database\Driver\Firebird\FirebirdDriver;

class FirebirdWrapDriver extends FirebirdDriver implements WrapDriverInterface
{
    use WrapDriverTrait;
}
