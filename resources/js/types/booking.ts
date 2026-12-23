import type { Reference } from '@headless/types/records';

export type AppointmentStatus = 'booked' | 'completed' | 'no_show' | 'cancelled';

export interface BookingService extends Reference {
    description: string | null;
    duration_minutes: number;
    buffer_minutes: number;
    price: string | null;
    currency: string;
    is_active: boolean;
}

export interface BookableService extends Reference {
    description: string | null;
    duration_minutes: number;
    price: string | null;
    currency: string;
    providers: Reference[];
}

export interface WorkingHours {
    weekday: number;
    starts_at: string;
    ends_at: string;
}

export interface BookingProvider extends Reference {
    user: Reference | null;
    is_active: boolean;
    services: Reference[];
    hours: WorkingHours[];
}

export interface TimeOff {
    id: number;
    provider: Reference | null;
    starts_at: string;
    ends_at: string;
    reason: string | null;
}

export interface Appointment {
    id: number;
    service: Reference;
    provider: Reference;
    starts_at: string;
    ends_at: string;
    status: AppointmentStatus;
    price: string | null;
    currency: string;
    customer_name: string;
    customer_email: string | null;
    customer_phone: string | null;
    note: string | null;
    cancelled_at: string | null;
    created_at: string | null;
}

export interface CustomerAppointment {
    reference: string;
    service: string;
    provider: string;
    starts_at: string;
    ends_at: string;
    status: AppointmentStatus;
    price: string | null;
    currency: string;
    customer_name: string;
    can_cancel: boolean;
}

export interface DaySlots {
    date: string;
    slots: string[];
}
