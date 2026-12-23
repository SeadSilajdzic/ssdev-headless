<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CalendarOff } from '@lucide/vue';
import { computed } from 'vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import { wallClock } from '@headless/support/dates';
import type { TimeOff } from '@headless/types/booking';
import type { Paginated, Reference } from '@headless/types/records';

const props = defineProps<{ timeOff: Paginated<TimeOff>; providers: Reference[]; timezone: string; indexUrl: string }>();

// Select options cannot be empty, so "everyone" needs a value of its own.
const EVERYONE = 'everyone';

const t = useTrans();
const { formatDay, formatTime } = useFormat();
const form = useForm({ provider_id: EVERYONE, starts_at: '', ends_at: '', reason: '' });
const providerOptions = computed(() => [{ value: EVERYONE, label: t('booking.time_off.everyone') }, ...props.providers.map((provider) => ({ value: String(provider.id), label: provider.name }))]);
const moment = (value: string): string => `${formatDay(wallClock(value).date)}, ${formatTime(value, props.timezone)}`;

function add(): void {
    form.transform((fields) => ({ ...fields, provider_id: fields.provider_id === EVERYONE ? null : fields.provider_id }));
    form.post(props.indexUrl, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <AppLayout :title="t('booking.time_off.title')">
        <div class="space-y-6">
            <BaseCard :title="t('booking.time_off.title')" :description="t('booking.time_off.description')">
                <EmptyState v-if="timeOff.data.length === 0" :icon="CalendarOff" :title="t('booking.time_off.empty_title')" :description="t('booking.time_off.empty_description')" />
                <ul v-else class="divide-y divide-ink-100">
                    <li v-for="entry in timeOff.data" :key="entry.id" class="flex flex-wrap items-center justify-between gap-3 py-3" data-test="time-off">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold">{{ entry.provider?.name ?? t('booking.time_off.everyone') }}</p>
                            <p class="text-sm text-ink-500">{{ moment(entry.starts_at) }} – {{ moment(entry.ends_at) }}</p>
                            <p v-if="entry.reason" class="text-sm break-words">{{ entry.reason }}</p>
                        </div>
                        <DeleteButton
                            variant="link"
                            size="sm"
                            :url="`${indexUrl}/${entry.id}`"
                            :label="t('booking.time_off.delete')"
                            :title="t('booking.time_off.delete_title')"
                            :description="t('booking.time_off.delete_description')"
                        />
                    </li>
                </ul>
                <BasePagination
                    v-if="timeOff.meta.last_page > 1"
                    class="mt-4"
                    :current-page="timeOff.meta.current_page"
                    :last-page="timeOff.meta.last_page"
                    :from="timeOff.meta.from"
                    :to="timeOff.meta.to"
                    :total="timeOff.meta.total"
                    :url="(page) => `${indexUrl}?page=${page}`"
                />
            </BaseCard>
            <BaseCard :title="t('booking.time_off.add')" :description="t('booking.timezone', { timezone })">
                <form class="grid max-w-2xl items-start gap-4 sm:grid-cols-2" novalidate @submit.prevent="add">
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.provider')" :error="form.errors.provider_id">
                        <BaseSelect :id="id" v-model="form.provider_id" :options="providerOptions" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.reason')" :error="form.errors.reason">
                        <BaseInput :id="id" v-model="form.reason" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.from')" :error="form.errors.starts_at" required>
                        <BaseInput :id="id" v-model="form.starts_at" type="datetime-local" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.to')" :error="form.errors.ends_at" required>
                        <BaseInput :id="id" v-model="form.ends_at" type="datetime-local" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <div>
                        <BaseButton type="submit" :loading="form.processing" data-test="add-time-off">{{ t('booking.time_off.add') }}</BaseButton>
                    </div>
                </form>
            </BaseCard>
        </div>
    </AppLayout>
</template>
