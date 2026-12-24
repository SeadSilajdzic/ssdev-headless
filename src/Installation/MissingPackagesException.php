<?php

namespace Ssdev\Headless\Installation;

use RuntimeException;

final class MissingPackagesException extends RuntimeException
{
    public function __construct(string $instructions)
    {
        parent::__construct("Composer could not install a package the selected features need. {$instructions}");
    }
}
