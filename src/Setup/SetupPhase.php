<?php

namespace Ssdev\Headless\Setup;

enum SetupPhase: string
{
    case Files = 'files';
    case Database = 'database';
    case Frontend = 'frontend';

    public function label(): string
    {
        return match ($this) {
            self::Files => 'Install packages and files',
            self::Database => 'Run the migrations',
            self::Frontend => 'Build the frontend',
        };
    }
}
