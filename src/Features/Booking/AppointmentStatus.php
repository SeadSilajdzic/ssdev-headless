<?php

namespace Ssdev\Headless\Features\Booking;

enum AppointmentStatus: string
{
    case Booked = 'booked';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
}
