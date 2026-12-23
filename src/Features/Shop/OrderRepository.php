<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class OrderRepository
{
    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate(Order::query()->with('lines'), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Order
    {
        return Order::query()->with('lines')->findOrFail($id);
    }

    public function findByReferenceOrFail(string $reference): Order
    {
        return Order::query()->with('lines')->where('reference', $reference)->firstOrFail();
    }

    public function findForUpdate(Order $order): Order
    {
        return Order::query()->with('lines')->lockForUpdate()->findOrFail($order->id);
    }

    public function nextNumber(): int
    {
        return (int) Order::query()->max('number') + 1;
    }
}
