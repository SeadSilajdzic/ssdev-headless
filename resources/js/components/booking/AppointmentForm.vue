<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useAvailability } from '@headless/composables/useAvailability';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import { wallClock } from '@headless/support/dates';
import type { Appointment, BookingProvider, BookingService } from '@headless/types/booking';

const props = defineProps<{
    appointment?: Appointment;
    services: BookingService[];
    providers: BookingProvider[];
    timezone: string;
    availabilityUrl: string;
    submitUrl: string;
    preset?: { date: string; provider: number | null };
}>();
const emit = defineEmits<{ saved: [] }>();

const t = useTrans();
const { formatTime } = useFormat();
const { days, state, load, reset } = useAvailability(() => props.availabilityUrl);
const current = props.appointment ? wallClock(props.appointment.starts_at) : null;

function firstService(): number | undefined {
    const preset = props.providers.find((provider) => provider.id === props.preset?.provider);

    return (preset?.services[0] ?? props.services.find((service) => service.is_active) ?? props.services[0])?.id;
}

const form = useForm({
    service_id: String(props.appointment?.service.id ?? firstService() ?? ''),
    provider_id: String(props.appointment?.provider.id ?? props.preset?.provider ?? ''),
    date: current?.date ?? props.preset?.date ?? '',
    time: current?.time ?? '',
    customer_name: props.appointment?.customer_name ?? '',
    customer_email: props.appointment?.customer_email ?? '',
    customer_phone: props.appointment?.customer_phone ?? '',
    note: props.appointment?.note ?? '',
});

// Date and time are two inputs, while the server validates one value.
const errors = computed(() => form.errors as Record<string, string | undefined>);
const serviceOptions = computed(() => props.services.map((service) => ({ value: String(service.id), label: service.name })));
const providerOptions = computed(() =>
    props.providers
        .filter((provider) => String(provider.id) === form.provider_id || provider.services.some((service) => String(service.id) === form.service_id))
        .map((provider) => ({ value: String(provider.id), label: provider.name })),
);
const slots = computed(() => days.value[0]?.slots ?? []);
const isBookable = computed(() => props.services.some((service) => String(service.id) === form.service_id && service.is_active));

watch(
    () => [form.service_id, form.provider_id, form.date],
    () => {
        if (form.service_id && form.provider_id && form.date && isBookable.value) {
            load({ service: Number(form.service_id), provider: Number(form.provider_id), from: form.date, days: 1 });
        } else {
            reset();
        }
    },
    { immediate: true },
);

function submit(): void {
    form.transform(({ date, time, ...fields }) => ({ ...fields, starts_at: date && time ? `${date}T${time}` : '' }));
    form.submit(props.appointment ? 'put' : 'post', props.submitUrl, { preserveScroll: true, onSuccess: () => emit('saved') });
}
</script>

<template>
    <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.service')" :error="form.errors.service_id" required>
            <BaseSelect :id="id" v-model="form.service_id" :options="serviceOptions" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.provider')" :error="form.errors.provider_id" required>
            <BaseSelect :id="id" v-model="form.provider_id" :options="providerOptions" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <div class="grid gap-4 sm:grid-cols-2">
            <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.schedule.date')" :error="errors.starts_at" :hint="t('booking.timezone', { timezone })" required>
                <BaseInput :id="id" v-model="form.date" type="date" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
            </FormField>
            <FormField v-slot="{ id, describedBy }" :label="t('booking.fields.time')" required>
                <BaseInput :id="id" v-model="form.time" type="time" autocomplete="off" :invalid="!!errors.starts_at" :aria-describedby="describedBy" />
            </FormField>
        </div>
        <div v-if="state !== 'idle'" aria-live="polite">
            <p class="text-sm font-medium text-ink-700">{{ t('booking.appointments.free_times') }}</p>
            <p v-if="state === 'failed'" class="mt-1 text-sm text-rose-600">{{ t('booking.appointments.free_times_failed') }}</p>
            <p v-else-if="state === 'ready' && slots.length === 0" class="mt-1 text-sm text-ink-500">{{ t('booking.appointments.no_free_times') }}</p>
            <div v-else class="mt-2 flex flex-wrap gap-2">
                <BaseButton
                    v-for="slot in slots"
                    :key="slot"
                    size="sm"
                    :variant="wallClock(slot).time === form.time ? 'primary' : 'ghost'"
                    :aria-pressed="wallClock(slot).time === form.time"
                    data-test="free-time"
                    @click="form.time = wallClock(slot).time"
                >
                    {{ formatTime(slot, timezone) }}
                </BaseButton>
            </div>
        </div>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.customer')" :error="form.errors.customer_name" required>
            <BaseInput :id="id" v-model="form.customer_name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.email')" :error="form.errors.customer_email" :hint="t('booking.appointments.email_hint')">
            <BaseInput :id="id" v-model="form.customer_email" type="email" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.phone')" :error="form.errors.customer_phone">
            <BaseInput :id="id" v-model="form.customer_phone" type="tel" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.note')" :error="form.errors.note">
            <BaseTextarea :id="id" v-model="form.note" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>

        <div class="flex gap-2">
            <BaseButton type="submit" :loading="form.processing">{{ t('common.actions.save') }}</BaseButton>
            <slot name="actions" />
        </div>
    </form>
</template>
