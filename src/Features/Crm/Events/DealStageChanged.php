<?php

namespace Ssdev\Headless\Features\Crm\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Auth\User;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Crm\Stage;

final class DealStageChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Deal $deal,
        public readonly Stage $from,
        public readonly Stage $to,
        public readonly User $actor,
    ) {}
}
