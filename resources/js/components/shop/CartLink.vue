<script setup lang="ts">
import { ShoppingCart } from '@lucide/vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import { useTrans } from '@headless/i18n';

defineProps<{ href: string; count: number }>();

const t = useTrans();
</script>

<template>
    <BaseButton :href="href" variant="ghost" size="sm" :aria-label="t('shop.public.cart_with_count', { count })" data-test="cart-link">
        <ShoppingCart class="h-4 w-4" aria-hidden="true" />{{ t('shop.public.cart') }}
        <span v-if="count > 0" class="rounded-full bg-mint-900 px-2 text-xs text-white">{{ count }}</span>
    </BaseButton>
</template>
