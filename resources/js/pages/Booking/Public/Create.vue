<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { CalendarDays, ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import HoneypotField from '@headless/components/auth/HoneypotField.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSpinner from '@headless/components/ui/BaseSpinner.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useAvailability } from '@headless/composables/useAvailability';
import { useFormat } from '@headless/composables/useFormat';
import { useHoneypot } from '@headless/composables/useHoneypot';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import { addDays, wallClock } from '@headless/support/dates';
import type { BookableService } from '@headless/types/booking';

const props = defineProps<{ services: BookableService[]; today: string; lastDay: string; timezone: string; availabilityUrl: string; storeUrl: string }>();

const DAYS_SHOWN = 7;
const choiceClasses = 'rounded-xl border p-4 text-left transition hover:border-mint-400';
const slotClasses = 'rounded-lg border px-2 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-40';
const selectedClasses = 'border-mint-900 bg-mint-900 text-white';
const idleClasses = 'border-ink-200 text-ink-700 enabled:hover:border-mint-400 enabled:hover:bg-mint-50';

const t = useTrans();
const page = usePage();
const { formatDay, formatMoney, formatTime } = useFormat();
const { days, state, load } = useAvailability(() => props.availabilityUrl);
const trap = ref('');
const withHoneypot = useHoneypot(trap);

const service = ref<BookableService | null>(props.services.length === 1 ? props.services[0] : null);
const from = ref(props.today);
const form = useForm({
    provider_id: null as number | null,
    starts_at: '',
    name: page.props.auth.user?.name ?? '',
    email: page.props.auth.user?.email ?? '',
    phone: '',
    note: '',
});

const chosenDate = ref('');
const daysWithTimes = computed(() => days.value.filter((candidate) => candidate.slots.length > 0));
const day = computed(() => daysWithTimes.value.find((candidate) => candidate.date === chosenDate.value) ?? daysWithTimes.value[0]);
const summary = computed(() => {
    const time = `${formatDay(wallClock(form.starts_at).date)}, ${formatTime(form.starts_at, props.timezone)}`;

    return t('booking.public.summary', { service: service.value?.name ?? '', time });
});

function loadTimes(): void {
    if (service.value) {
        load({ service: service.value.id, provider: form.provider_id, from: from.value, days: DAYS_SHOWN });
    }
}

function chooseService(chosen: BookableService): void {
    service.value = chosen;
    form.provider_id = null;
}

function chooseDay(date: string): void {
    chosenDate.value = date;
    form.starts_at = '';
}

watch(
    () => [service.value, form.provider_id, from.value],
    () => {
        form.starts_at = '';
        loadTimes();
    },
    { immediate: true },
);

function submit(): void {
    form.transform((fields) => withHoneypot({ ...fields, service_id: service.value?.id }));
    form.post(props.storeUrl, {
        preserveScroll: true,
        onError: (errors) => {
            // Someone else took the time, so the list on the screen is out of date.
            if (errors.starts_at) {
                form.starts_at = '';
                loadTimes();
            }
        },
    });
}
</script>

<template>
    <PublicLayout :title="t('booking.public.title')" :subtitle="t('booking.timezone', { timezone })">
        <EmptyState v-if="services.length === 0" :icon="CalendarDays" :title="t('booking.public.none_title')" :description="t('booking.public.none_description')" />
        <form v-else class="space-y-6" novalidate @submit.prevent="submit">
            <BaseCard :title="t('booking.public.choose_service')">
                <div class="grid gap-3 sm:grid-cols-2">
                    <button
                        v-for="option in services"
                        :key="option.id"
                        type="button"
                        :class="[choiceClasses, service?.id === option.id ? 'border-mint-600 bg-mint-50 ring-1 ring-mint-600' : 'border-ink-200']"
                        :aria-pressed="service?.id === option.id"
                        data-test="service"
                        @click="chooseService(option)"
                    >
                        <span class="block font-semibold">{{ option.name }}</span>
                        <span class="mt-1 block text-sm text-ink-500">
                            {{ t('booking.minutes', { count: option.duration_minutes }) }}<template v-if="option.price"> · {{ formatMoney(option.price, option.currency) }}</template>
                        </span>
                        <span v-if="option.description" class="mt-2 block text-sm break-words whitespace-pre-line text-ink-600">{{ option.description }}</span>
                    </button>
                </div>
            </BaseCard>

            <BaseCard v-if="service && service.providers.length > 1" :title="t('booking.public.choose_provider')">
                <div class="flex flex-wrap gap-2">
                    <BaseButton :variant="form.provider_id === null ? 'primary' : 'ghost'" :aria-pressed="form.provider_id === null" @click="form.provider_id = null">{{ t('booking.public.anyone') }}</BaseButton>
                    <BaseButton
                        v-for="provider in service.providers"
                        :key="provider.id"
                        :variant="form.provider_id === provider.id ? 'primary' : 'ghost'"
                        :aria-pressed="form.provider_id === provider.id"
                        data-test="provider"
                        @click="form.provider_id = provider.id"
                    >
                        {{ provider.name }}
                    </BaseButton>
                </div>
            </BaseCard>

            <BaseCard v-if="service" :title="t('booking.public.choose_time')">
                <template #actions>
                    <div class="flex shrink-0 gap-2">
                        <BaseButton variant="ghost" size="sm" :disabled="from <= today" data-test="previous-week" @click="from = addDays(from, -DAYS_SHOWN)">
                            <ChevronLeft class="h-4 w-4" aria-hidden="true" />{{ t('booking.public.previous_week') }}
                        </BaseButton>
                        <BaseButton variant="ghost" size="sm" :disabled="addDays(from, DAYS_SHOWN) > lastDay" data-test="next-week" @click="from = addDays(from, DAYS_SHOWN)">
                            {{ t('booking.public.next_week') }}<ChevronRight class="h-4 w-4" aria-hidden="true" />
                        </BaseButton>
                    </div>
                </template>
                <p v-if="form.errors.starts_at" role="alert" class="mb-4 text-sm text-rose-600">{{ form.errors.starts_at }}</p>
                <div aria-live="polite" :aria-busy="state === 'loading'">
                    <BaseSpinner v-if="state === 'loading' && days.length === 0" />
                    <div v-else-if="state === 'failed'" class="space-y-3">
                        <p class="text-sm text-rose-600">{{ t('booking.public.times_failed') }}</p>
                        <BaseButton variant="ghost" size="sm" @click="loadTimes">{{ t('booking.public.retry') }}</BaseButton>
                    </div>
                    <p v-else-if="!day" class="text-sm text-ink-500" data-test="no-times">{{ t('booking.public.no_times') }}</p>
                    <div v-else class="space-y-5" :class="{ 'opacity-50': state === 'loading' }">
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                            <button
                                v-for="candidate in days"
                                :key="candidate.date"
                                type="button"
                                :class="[slotClasses, day?.date === candidate.date ? selectedClasses : idleClasses]"
                                :aria-pressed="day?.date === candidate.date"
                                :disabled="state === 'loading' || candidate.slots.length === 0"
                                data-test="day"
                                @click="chooseDay(candidate.date)"
                            >
                                {{ formatDay(candidate.date) }}
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                            <button
                                v-for="slot in day?.slots"
                                :key="slot"
                                type="button"
                                :class="[slotClasses, form.starts_at === slot ? selectedClasses : idleClasses]"
                                :aria-pressed="form.starts_at === slot"
                                :disabled="state === 'loading'"
                                data-test="slot"
                                @click="form.starts_at = slot"
                            >
                                {{ formatTime(slot, timezone) }}
                            </button>
                        </div>
                    </div>
                </div>
            </BaseCard>

            <BaseCard v-if="form.starts_at" :title="t('booking.public.your_details')" :description="summary">
                <div class="max-w-xl space-y-5">
                    <HoneypotField v-model="trap" />
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.public.name')" :error="form.errors.name" required>
                        <BaseInput :id="id" v-model="form.name" autocomplete="name" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.email')" :error="form.errors.email" :hint="t('booking.public.email_hint')" required>
                        <BaseInput :id="id" v-model="form.email" type="email" autocomplete="email" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.phone')" :error="form.errors.phone">
                        <BaseInput :id="id" v-model="form.phone" type="tel" autocomplete="tel" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.public.note')" :error="form.errors.note">
                        <BaseTextarea :id="id" v-model="form.note" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <BaseButton type="submit" size="lg" :loading="form.processing" data-test="book">{{ t('booking.public.book') }}</BaseButton>
                </div>
            </BaseCard>
        </form>
    </PublicLayout>
</template>
