<?php

namespace Ssdev\Headless\Support;

use Illuminate\Contracts\Config\Repository;

/**
 * Rows per page of the package's lists, as set in config/headless.php.
 */
final class PageSize
{
    public function __construct(private Repository $config) {}

    public function default(): int
    {
        return $this->limit((int) $this->config->get('headless.pagination.per_page'));
    }

    public function max(): int
    {
        return max((int) $this->config->get('headless.pagination.max_per_page'), 1);
    }

    public function limit(int $perPage): int
    {
        return min(max($perPage, 1), $this->max());
    }
}
