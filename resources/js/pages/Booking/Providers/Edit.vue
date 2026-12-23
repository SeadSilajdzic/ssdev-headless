<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import WorkingHoursEditor from '@headless/components/booking/WorkingHoursEditor.vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseCheckbox from '@headless/components/ui/BaseCheckbox.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import BaseSwitch from '@headless/components/ui/BaseSwitch.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { BookingProvider, WorkingHours } from '@headless/types/booking';
import type { Reference } from '@headless/types/records';

const props = defineProps<{ provider: BookingProvider | null; services: Reference[]; members: Reference[]; timezone: string; indexUrl: string; submitUrl: string }>();

// Select options cannot be empty, so "no account" needs a value of its own.
const NOBODY = 'nobody';
const WORKDAYS = [1, 2, 3, 4, 5];

const t = useTrans();
const page = usePage();
const title = computed(() => (props.provider ? t('booking.providers.edit') : t('booking.providers.new')));
const initialHours: WorkingHours[] = props.provider?.hours ?? WORKDAYS.map((weekday) => ({ weekday, starts_at: '09:00', ends_at: '17:00' }));
const form = useForm({
    name: props.provider?.name ?? '',
    user_id: String(props.provider?.user?.id ?? NOBODY),
    is_active: props.provider?.is_active ?? true,
    services: (props.provider?.services ?? props.services).map((service) => service.id),
    hours: initialHours,
});
const errors = computed(() => form.errors as Record<string, string | undefined>);

const memberOptions = computed(() => {
    const current = props.provider?.user;
    // Someone who lost access may stay linked.
    const members = current && !props.members.some((member) => member.id === current.id) ? [current, ...props.members] : props.members;

    return [{ value: NOBODY, label: t('booking.fields.no_account') }, ...members.map((member) => ({ value: String(member.id), label: member.name }))];
});

function toggle(service: Reference, offered: boolean): void {
    form.services = offered ? [...form.services, service.id] : form.services.filter((id) => id !== service.id);
}

function submit(): void {
    form.transform((fields) => ({ ...fields, user_id: fields.user_id === NOBODY ? null : fields.user_id }));
    form.submit(props.provider ? 'put' : 'post', props.submitUrl, { preserveScroll: true });
}
</script>

<template>
    <AppLayout :title="title" :breadcrumbs="[{ label: t('booking.providers.title'), href: indexUrl }, { label: provider?.name ?? title }]">
        <template v-if="provider" #actions>
            <DeleteButton
                :url="submitUrl"
                :label="t('booking.providers.delete')"
                :title="t('booking.providers.delete_title', { name: provider.name })"
                :description="t('booking.providers.delete_description')"
            />
        </template>
        <BaseAlert v-if="page.props.errors.provider" variant="error" class="mb-6">{{ page.props.errors.provider }}</BaseAlert>
        <form class="space-y-6" novalidate @submit.prevent="submit">
            <BaseCard>
                <div class="max-w-xl space-y-5">
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.name')" :error="form.errors.name" required>
                        <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.account')" :error="form.errors.user_id" :hint="t('booking.fields.account_hint')">
                        <BaseSelect :id="id" v-model="form.user_id" :options="memberOptions" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <BaseSwitch v-model="form.is_active" :label="t('booking.fields.is_active')" />
                </div>
            </BaseCard>
            <BaseCard :title="t('booking.providers.services')">
                <p v-if="services.length === 0" class="text-sm text-ink-500">{{ t('booking.providers.no_services') }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <BaseCheckbox
                        v-for="service in services"
                        :key="service.id"
                        :label="service.name"
                        :model-value="form.services.includes(service.id)"
                        @update:model-value="(offered) => toggle(service, offered)"
                    />
                </div>
            </BaseCard>
            <BaseCard :title="t('booking.providers.hours')" :description="t('booking.timezone', { timezone })">
                <WorkingHoursEditor v-model="form.hours" :errors="errors" />
            </BaseCard>
            <BaseButton type="submit" :loading="form.processing">{{ t('common.actions.save') }}</BaseButton>
        </form>
    </AppLayout>
</template>
