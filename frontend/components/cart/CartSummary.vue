<script setup lang="ts">
import type { CartQuote } from '~/types/cart'

const props = defineProps<{
  quote?: CartQuote
  pending: boolean
  error: string
  hasItems: boolean
}>()
const emit = defineEmits<{ retry: [] }>()
const money = useMoneyFormat()
const savings = computed(() => props.quote?.lines.reduce((total, line) => total + line.discount, 0) ?? 0)
</script>

<template>
  <aside class="cart-panel" aria-labelledby="summary-title" :aria-busy="pending && hasItems">
    <h2 id="summary-title" class="text-xl font-extrabold">Итого</h2>
    <div v-if="quote" aria-live="polite">
      <div class="money mt-2 text-[2.4rem] font-black leading-tight tracking-tight" data-cart-total>{{ money(quote.total) }}</div>
      <dl class="mt-5 grid grid-cols-[1fr_auto] gap-x-4 gap-y-2.5 text-sm">
        <dt class="text-muted">Товары со скидками</dt>
        <dd class="money text-right font-extrabold">{{ money(quote.subtotal) }}</dd>
        <dt v-if="savings > 0" class="text-muted">Вы экономите</dt>
        <dd v-if="savings > 0" class="money text-right font-extrabold text-primary-600">{{ money(savings) }}</dd>
        <dt class="text-muted">Доставка</dt>
        <dd class="money text-right font-extrabold">{{ quote.delivery.price ? money(quote.delivery.price) : 'Бесплатно' }}</dd>
      </dl>
      <p v-if="quote.gift" class="mt-5 rounded-lg bg-primary-80 px-4 py-3 text-sm">
        <strong class="block">Подарок к заказу</strong>
        {{ quote.gift }}
      </p>
      <h3 class="mt-6 border-t border-border pt-5 text-sm font-extrabold">Платежи по продавцам</h3>
      <dl class="mt-3 grid grid-cols-[1fr_auto] gap-x-4 gap-y-2.5 text-sm">
        <template v-for="payment in quote.payments" :key="payment.seller_id">
          <dt class="text-muted">{{ payment.seller_name }}</dt>
          <dd class="money text-right font-extrabold">{{ money(payment.amount) }}</dd>
        </template>
      </dl>
    </div>
    <p v-else-if="!hasItems" class="mt-3 text-sm text-muted">Добавьте товары, чтобы увидеть расчёт.</p>
    <p v-else-if="pending" class="mt-3 text-sm text-muted" role="status">Рассчитываем корзину…</p>
    <div v-else-if="error" class="mt-3">
      <p class="text-sm text-primary-600" role="alert">{{ error }}</p>
      <button type="button" class="control-button mt-3" @click="emit('retry')">Повторить</button>
    </div>
  </aside>
</template>
