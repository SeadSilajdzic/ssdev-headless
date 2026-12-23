<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import RecordDetails, { type RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';
import { useTrans } from '@headless/i18n';
import type { RecordAbilities } from '@headless/types/crm';

const props = defineProps<{ title: string; name: string; details: RecordDetail[]; can: RecordAbilities; deleteLabel: string; deleteUrl: string }>();

const t = useTrans();
const editing = ref(false);
const confirmingDelete = ref(false);
const deleting = ref(false);

function remove(): void {
    router.delete(props.deleteUrl, {
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <BaseCard :title="title">
        <template v-if="!editing" #actions>
            <div class="flex gap-2">
                <BaseButton v-if="can.edit" variant="ghost" size="sm" data-test="edit-record" @click="editing = true">{{ t('crm.actions.edit') }}</BaseButton>
                <BaseButton v-if="can.delete" variant="ghost" size="sm" data-test="delete-record" @click="confirmingDelete = true">{{ deleteLabel }}</BaseButton>
            </div>
        </template>

        <slot v-if="editing" name="form" :close="() => (editing = false)" />
        <template v-else>
            <RecordDetails :details="details" />
            <slot />
        </template>

        <ConfirmDialog
            v-model:open="confirmingDelete"
            :title="t('crm.delete.title', { name })"
            :description="t('crm.delete.description')"
            :confirm-label="deleteLabel"
            :loading="deleting"
            destructive
            @confirm="remove"
        />
    </BaseCard>
</template>
