<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSwitch from '@headless/components/ui/BaseSwitch.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { BookingService } from '@headless/types/booking';

const props = defineProps<{ service: BookingService | null; currency: string; indexUrl: string; submitUrl: string }>();

const t = useTrans();
const page = usePage();
const title = computed(() => (props.service ? t('booking.services.edit') : t('booking.services.new')));
const form = useForm({
    name: props.service?.name ?? '',
    description: props.service?.description ?? '',
    duration_minutes: String(props.service?.duration_minutes ?? 60),
    buffer_minutes: String(props.service?.buffer_minutes ?? 0),
    price: props.service?.price ?? '',
    is_active: props.service?.is_active ?? true,
});

function submit(): void {
    form.submit(props.service ? 'put' : 'post', props.submitUrl, { preserveScroll: true });
}
</script>

<template>
    <AppLayout :title="title" :breadcrumbs="[{ label: t('booking.services.title'), href: indexUrl }, { label: service?.name ?? title }]">
        <template v-if="service" #actions>
            <DeleteButton
                :url="submitUrl"
                :label="t('booking.services.delete')"
                :title="t('booking.services.delete_title', { name: service.name })"
                :description="t('booking.services.delete_description')"
            />
        </template>
        <BaseAlert v-if="page.props.errors.service" variant="error" class="mb-6">{{ page.props.errors.service }}</BaseAlert>
        <BaseCard>
            <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.name')" :error="form.errors.name" required>
                    <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.description')" :error="form.errors.description">
                    <BaseTextarea :id="id" v-model="form.description" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.duration')" :error="form.errors.duration_minutes" required>
                    <BaseInput :id="id" v-model="form.duration_minutes" inputmode="numeric" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.buffer')" :error="form.errors.buffer_minutes" :hint="t('booking.fields.buffer_hint')">
                    <BaseInput :id="id" v-model="form.buffer_minutes" inputmode="numeric" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('booking.fields.price', { currency })" :error="form.errors.price" :hint="t('booking.fields.price_hint')">
                    <BaseInput :id="id" v-model="form.price" inputmode="decimal" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <BaseSwitch v-model="form.is_active" :label="t('booking.fields.is_active')" />
                <BaseButton type="submit" :loading="form.processing">{{ t('common.actions.save') }}</BaseButton>
            </form>
        </BaseCard>
    </AppLayout>
</template>
