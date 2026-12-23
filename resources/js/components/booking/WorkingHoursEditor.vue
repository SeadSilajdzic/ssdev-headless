<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import BaseIconButton from '@headless/components/ui/BaseIconButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import { useTrans } from '@headless/i18n';
import type { WorkingHours } from '@headless/types/booking';

// Keyed like the server's messages: "hours", "hours.2.ends_at".
defineProps<{ errors: Record<string, string | undefined> }>();

const WEEKDAYS = [1, 2, 3, 4, 5, 6, 7];
const DEFAULT_HOURS = { starts_at: '09:00', ends_at: '17:00' };

const model = defineModel<WorkingHours[]>({ required: true });
const t = useTrans();

const dayName = (weekday: number): string => t(`booking.weekdays.${weekday}`);
const entriesOn = (weekday: number): { hours: WorkingHours; index: number }[] => model.value.map((hours, index) => ({ hours, index })).filter(({ hours }) => hours.weekday === weekday);

function add(weekday: number): void {
    model.value = [...model.value, { weekday, ...DEFAULT_HOURS }];
}

function change(index: number, changes: Partial<WorkingHours>): void {
    model.value = model.value.map((hours, position) => (position === index ? { ...hours, ...changes } : hours));
}

function remove(index: number): void {
    model.value = model.value.filter((_, position) => position !== index);
}
</script>

<template>
    <ul class="divide-y divide-ink-100">
        <li v-for="weekday in WEEKDAYS" :key="weekday" class="flex flex-wrap items-start gap-x-4 gap-y-2 py-3" :data-test="`weekday-${weekday}`">
            <span class="flex-1 pt-2 text-sm font-medium sm:w-28 sm:flex-none">{{ dayName(weekday) }}</span>
            <div class="order-last w-full space-y-2 sm:order-none sm:w-auto sm:flex-1">
                <p v-if="entriesOn(weekday).length === 0" class="pt-2 text-sm text-ink-500">{{ t('booking.providers.day_off') }}</p>
                <div v-for="{ hours, index } in entriesOn(weekday)" :key="index">
                    <div class="flex items-center gap-2">
                        <BaseInput
                            class="w-[6.75rem] sm:w-32"
                            type="time"
                            :model-value="hours.starts_at"
                            :aria-label="t('booking.providers.opens', { day: dayName(weekday) })"
                            :invalid="!!errors[`hours.${index}.starts_at`]"
                            @update:model-value="(starts_at) => change(index, { starts_at })"
                        />
                        <span aria-hidden="true">–</span>
                        <BaseInput
                            class="w-[6.75rem] sm:w-32"
                            type="time"
                            :model-value="hours.ends_at"
                            :aria-label="t('booking.providers.closes', { day: dayName(weekday) })"
                            :invalid="!!errors[`hours.${index}.ends_at`]"
                            @update:model-value="(ends_at) => change(index, { ends_at })"
                        />
                        <BaseIconButton :label="t('booking.providers.remove_hours', { day: dayName(weekday) })" @click="remove(index)"><X class="h-4 w-4" aria-hidden="true" /></BaseIconButton>
                    </div>
                    <p v-if="errors[`hours.${index}.starts_at`] ?? errors[`hours.${index}.ends_at`]" role="alert" class="mt-1 text-xs text-rose-600">
                        {{ errors[`hours.${index}.starts_at`] ?? errors[`hours.${index}.ends_at`] }}
                    </p>
                </div>
            </div>
            <BaseIconButton :label="t('booking.providers.add_hours', { day: dayName(weekday) })" data-test="add-hours" @click="add(weekday)"><Plus class="h-4 w-4" aria-hidden="true" /></BaseIconButton>
        </li>
    </ul>
    <p v-if="errors.hours" role="alert" class="mt-2 text-xs text-rose-600">{{ errors.hours }}</p>
</template>
