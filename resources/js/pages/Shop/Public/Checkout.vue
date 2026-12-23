<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HoneypotField from '@headless/components/auth/HoneypotField.vue';
import OrderSummary from '@headless/components/shop/OrderSummary.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useHoneypot } from '@headless/composables/useHoneypot';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import { fromCents, toCents } from '@headless/support/money';
import type { Cart, PublicShippingMethod } from '@headless/types/shop';

const props = defineProps<{ cart: Cart; shippingMethods: PublicShippingMethod[]; paymentMethods: { key: string; label: string }[]; cartUrl: string; indexUrl: string; submitUrl: string }>();

const TEXT_FIELDS = [
    { key: 'name', label: 'shop.public.name', type: 'text', autocomplete: 'name', required: true },
    { key: 'email', label: 'shop.fields.email', type: 'email', autocomplete: 'email', required: true, hint: 'shop.public.email_hint' },
    { key: 'phone', label: 'shop.fields.phone', type: 'tel', autocomplete: 'tel', required: false },
    { key: 'address', label: 'shop.fields.address', type: 'text', autocomplete: 'street-address', required: true },
    { key: 'postal_code', label: 'shop.fields.postal_code', type: 'text', autocomplete: 'postal-code', required: true },
    { key: 'city', label: 'shop.fields.city', type: 'text', autocomplete: 'address-level2', required: true },
    { key: 'country', label: 'shop.fields.country', type: 'text', autocomplete: 'country-name', required: true },
] as const;
const choiceClasses = 'flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-ink-200 p-4 text-sm has-checked:border-mint-600 has-checked:bg-mint-50';

const t = useTrans();
const page = usePage();
const { formatMoney } = useFormat();
const trap = ref('');
const withHoneypot = useHoneypot(trap);
const form = useForm({
    name: page.props.auth.user?.name ?? '',
    email: page.props.auth.user?.email ?? '',
    phone: '',
    address: '',
    postal_code: '',
    city: '',
    country: '',
    note: '',
    shipping_method_id: props.shippingMethods[0]?.id ?? null,
    payment_method: props.paymentMethods[0]?.key ?? null,
});

const canOrder = computed(() => props.shippingMethods.length > 0 && props.paymentMethods.length > 0);
const subtotal = computed(() => toCents(props.cart.subtotal));
const costOf = ({ price, free_from }: PublicShippingMethod): number => (free_from !== null && subtotal.value >= toCents(free_from) ? 0 : toCents(price));
const shipping = computed(() => props.shippingMethods.find(({ id }) => id === form.shipping_method_id));
const shippingCost = computed(() => (shipping.value ? costOf(shipping.value) : 0));
const total = computed(() => fromCents(subtotal.value + shippingCost.value));
const lines = computed(() => props.cart.lines.map((line) => ({ product_name: line.product, variant_name: line.variant, unit_price: line.unit_price, quantity: line.quantity, total: line.total })));
// These belong to no field on the page.
const generalError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;

    return errors.items ?? errors.total;
});

function submit(): void {
    form.transform((fields) => withHoneypot({ ...fields, total: total.value }));
    form.post(props.submitUrl);
}
</script>

<template>
    <PublicLayout :title="t('shop.public.checkout')" wide>
        <BaseAlert v-if="!canOrder" variant="warning">{{ t('shop.public.unavailable') }}</BaseAlert>
        <form v-else class="grid items-start gap-6 lg:grid-cols-3" novalidate @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <BaseAlert v-if="generalError" variant="error" data-test="checkout-error">{{ generalError }}</BaseAlert>
                <BaseCard :title="t('shop.public.your_details')">
                    <HoneypotField v-model="trap" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField v-for="field in TEXT_FIELDS" :key="field.key" v-slot="{ id, describedBy, invalid }" :label="t(field.label)" :error="form.errors[field.key]" :hint="'hint' in field ? t(field.hint) : undefined" :required="field.required">
                            <BaseInput :id="id" v-model="form[field.key]" :type="field.type" :autocomplete="field.autocomplete" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" class="sm:col-span-2" :label="t('shop.public.note')" :error="form.errors.note">
                            <BaseTextarea :id="id" v-model="form.note" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>
                </BaseCard>
                <BaseCard :title="t('shop.public.shipping_method')">
                    <div role="radiogroup" :aria-label="t('shop.public.shipping_method')" class="space-y-3">
                        <label v-for="method in shippingMethods" :key="method.id" :class="choiceClasses" data-test="shipping">
                            <span class="flex min-w-0 items-center gap-3"><input v-model="form.shipping_method_id" type="radio" name="shipping_method_id" :value="method.id" class="accent-mint-600" /><span class="min-w-0 break-words">{{ method.name }}</span></span>
                            <span class="whitespace-nowrap">{{ costOf(method) === 0 ? t('shop.free') : formatMoney(method.price, cart.currency) }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.shipping_method_id" role="alert" class="mt-2 text-xs text-rose-600">{{ form.errors.shipping_method_id }}</p>
                </BaseCard>
                <BaseCard :title="t('shop.public.payment_method')">
                    <div role="radiogroup" :aria-label="t('shop.public.payment_method')" class="space-y-3">
                        <label v-for="method in paymentMethods" :key="method.key" :class="choiceClasses" data-test="payment">
                            <span class="flex items-center gap-3"><input v-model="form.payment_method" type="radio" name="payment_method" :value="method.key" class="accent-mint-600" />{{ method.label }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.payment_method" role="alert" class="mt-2 text-xs text-rose-600">{{ form.errors.payment_method }}</p>
                </BaseCard>
            </div>
            <BaseCard :title="t('shop.public.summary')">
                <OrderSummary :lines="lines" :currency="cart.currency" :subtotal="cart.subtotal" :shipping="fromCents(shippingCost)" :shipping-method="shipping?.name ?? ''" :total="total" />
                <BaseButton type="submit" size="lg" class="mt-6 w-full" :loading="form.processing" data-test="place-order">{{ t('shop.public.place_order') }}</BaseButton>
                <BaseButton :href="cartUrl" variant="link" size="sm" class="mt-2 w-full">{{ t('shop.public.back_to_cart') }}</BaseButton>
            </BaseCard>
        </form>
    </PublicLayout>
</template>
