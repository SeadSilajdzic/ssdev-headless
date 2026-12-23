<?php

namespace Ssdev\Headless\Features\Teams;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Ssdev\Headless\Support\Isolation;

final class TeamInvitationRateLimit
{
    public const NAME = 'headless.team-invitations';

    public function __construct(
        private Repository $config,
        private Isolation $isolation,
    ) {}

    public function register(): void
    {
        RateLimiter::for(self::NAME, fn (Request $request) => Limit::perMinute((int) $this->config->get('headless.rate_limits.team_invitations'))
            ->by($this->isolation->key('user|'.$request->user()?->getAuthIdentifier())));
    }
}
