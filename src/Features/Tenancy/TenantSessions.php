<?php

namespace Ssdev\Headless\Features\Tenancy;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\SessionManager;

/**
 * Database sessions live in the database of their level. A long-running server (Octane) keeps the session store of an
 * earlier request, which would still write to that request's database.
 */
final class TenantSessions
{
    private const DATABASE_DRIVER = 'database';

    public function __construct(
        private Application $app,
        private Repository $config,
        private SessionManager $sessions,
        private DatabaseManager $database,
    ) {}

    /**
     * Only the handler is replaced, as the redirector and guards hold on to the store itself.
     */
    public function reconnect(): void
    {
        if ($this->config->get('session.driver') !== self::DATABASE_DRIVER) {
            return;
        }

        $this->sessions->driver()->setHandler(new DatabaseSessionHandler(
            $this->database->connection($this->config->get('session.connection')),
            $this->config->get('session.table'),
            $this->config->get('session.lifetime'),
            $this->app,
        ));
    }
}
