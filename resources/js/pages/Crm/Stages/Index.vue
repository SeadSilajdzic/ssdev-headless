<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseIconButton from '@headless/components/ui/BaseIconButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmStage, StageType } from '@headless/types/crm';

const props = defineProps<{ stages: CrmStage[]; types: StageType[]; indexUrl: string; orderUrl: string }>();

const colors = { open: 'blue', won: 'mint', lost: 'rose' } as const;

const t = useTrans();
const page = usePage();
const newStage = useForm({ name: '', type: props.types[0] as string });
const rename = useForm({ name: '' });
const renamingId = ref<number | null>(null);
const deleting = ref<CrmStage | null>(null);
const busy = ref(false);

const error = computed(() => page.props.errors.stage);
const typeOptions = computed(() => props.types.map((type) => ({ value: type, label: t(`crm.deals.statuses.${type}`) })));

const options = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};

function add(): void {
    newStage.post(props.indexUrl, { preserveScroll: true, onSuccess: () => newStage.reset() });
}

function startRename(stage: CrmStage): void {
    rename.clearErrors();
    rename.name = stage.name;
    renamingId.value = stage.id;
}

function saveName(stage: CrmStage): void {
    rename.put(`${props.indexUrl}/${stage.id}`, { preserveScroll: true, onSuccess: () => (renamingId.value = null) });
}

function shift(index: number, by: -1 | 1): void {
    const ids = props.stages.map((stage) => stage.id);
    [ids[index], ids[index + by]] = [ids[index + by], ids[index]];
    router.put(props.orderUrl, { stages: ids }, options);
}

function remove(): void {
    router.delete(`${props.indexUrl}/${deleting.value?.id}`, {
        ...options,
        onFinish: () => {
            busy.value = false;
            deleting.value = null;
        },
    });
}
</script>

<template>
    <AppLayout :title="t('crm.stages.title')">
        <div class="space-y-6">
            <BaseAlert v-if="error" variant="error" data-test="stage-error">{{ error }}</BaseAlert>

            <BaseCard :title="t('crm.stages.title')" :description="t('crm.stages.description')">
                <ul class="divide-y divide-ink-100">
                    <li v-for="(stage, index) in stages" :key="stage.id" class="flex flex-wrap items-center gap-3 py-3" data-test="stage">
                        <div class="flex">
                            <BaseIconButton :label="t('crm.stages.move_up', { stage: stage.name })" class="disabled:opacity-30" :disabled="busy || index === 0" data-test="move-up" @click="shift(index, -1)">
                                <ArrowUp class="h-4 w-4" aria-hidden="true" />
                            </BaseIconButton>
                            <BaseIconButton
                                :label="t('crm.stages.move_down', { stage: stage.name })"
                                class="disabled:opacity-30"
                                :disabled="busy || index === stages.length - 1"
                                data-test="move-down"
                                @click="shift(index, 1)"
                            >
                                <ArrowDown class="h-4 w-4" aria-hidden="true" />
                            </BaseIconButton>
                        </div>

                        <form v-if="renamingId === stage.id" class="flex flex-1 flex-wrap items-end gap-2" novalidate @submit.prevent="saveName(stage)">
                            <FormField v-slot="{ id, describedBy, invalid }" class="min-w-48 flex-1" :label="t('crm.stages.name')" :error="rename.errors.name">
                                <BaseInput :id="id" v-model="rename.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" data-test="rename-input" />
                            </FormField>
                            <BaseButton type="submit" size="sm" :loading="rename.processing">{{ t('crm.actions.save') }}</BaseButton>
                            <BaseButton variant="ghost" size="sm" @click="renamingId = null">{{ t('common.actions.cancel') }}</BaseButton>
                        </form>
                        <template v-else>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ stage.name }}</span>
                            <BaseBadge :color="colors[stage.type]">{{ t(`crm.deals.statuses.${stage.type}`) }}</BaseBadge>
                            <BaseButton variant="ghost" size="sm" data-test="rename-stage" @click="startRename(stage)">{{ t('crm.stages.rename') }}</BaseButton>
                            <BaseButton variant="link" size="sm" data-test="delete-stage" @click="deleting = stage">{{ t('crm.stages.delete') }}</BaseButton>
                        </template>
                    </li>
                </ul>
            </BaseCard>

            <BaseCard :title="t('crm.stages.add')">
                <form class="grid max-w-2xl items-start gap-4 sm:grid-cols-2" novalidate @submit.prevent="add">
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.stages.name')" :error="newStage.errors.name" required>
                        <BaseInput :id="id" v-model="newStage.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.stages.type')" :error="newStage.errors.type">
                        <BaseSelect :id="id" v-model="newStage.type" :options="typeOptions" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <div>
                        <BaseButton type="submit" :loading="newStage.processing" data-test="add-stage">{{ t('crm.stages.add') }}</BaseButton>
                    </div>
                </form>
            </BaseCard>
        </div>

        <ConfirmDialog
            :open="deleting !== null"
            :title="t('crm.stages.delete_title', { stage: deleting?.name ?? '' })"
            :description="t('crm.stages.delete_description')"
            :confirm-label="t('crm.stages.delete')"
            :loading="busy"
            destructive
            @update:open="(open) => !open && (deleting = null)"
            @confirm="remove"
        />
    </AppLayout>
</template>
