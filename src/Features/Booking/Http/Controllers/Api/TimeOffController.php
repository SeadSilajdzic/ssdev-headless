<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveTimeOffRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\TimeOffResource;
use Ssdev\Headless\Features\Booking\TimeOff;
use Ssdev\Headless\Features\Booking\TimeOffRepository;

final class TimeOffController
{
    public function __construct(
        private TimeOffRepository $timeOff,
        private BookingClock $clock,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return TimeOffResource::collection($this->timeOff->upcoming());
    }

    public function store(SaveTimeOffRequest $request): JsonResponse
    {
        return TimeOffResource::make(TimeOff::query()->create($request->fields($this->clock)))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(string $timeOff): Response
    {
        $this->timeOff->findOrFail($timeOff)->delete();

        return response()->noContent();
    }
}
