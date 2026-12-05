<script setup lang="ts">
import type { DeliveryMethod } from '~/types/cart'

const {
  catalog, items, quantities, setQuantity, registered, delivery, promoCode, quote, pending, error, retry,
} = useCart()
const { data: catalogData, status: catalogStatus, refresh: refreshCatalog } = catalog
const money = useMoneyFormat()
const promoInput = ref('')
const deliveryOptions: { value: DeliveryMethod; label: string }[] = [
  { value: 'standard', label: 'Стандартная' },
  { value: 'express', label: 'Экспресс' },
]

const promoMessage = computed(() => {
  const promo = quote.value?.promo
  switch (promo?.status) {
    case 'applied': return `Промокод применён · скидка ${promo.discount_percent}%`
    case 'unknown': return 'Промокод не найден.'
    case 'inactive': return 'Промокод сейчас не действует.'
    case 'minimum_not_met': return `Промокод действует от ${money(promo.minimum_subtotal)} после скидок магазина.`
    default: return ''
  }
})

function applyPromo() {
  const code = promoInput.value.trim().toUpperCase()
  if (code === promoCode.value && error.value) retry()
  promoCode.value = code
}

function clearPromo() {
  promoInput.value = ''
  promoCode.value = ''
}
</script>

<template>
  <h1 class="text-4xl font-black leading-tight tracking-tight sm:text-5xl">Корзина</h1>
  <p v-if="catalogStatus === 'pending'" class="mt-6 text-muted" role="status">Загружаем каталог…</p>
  <div v-else-if="!catalogData" class="cart-panel mt-6">
    <p role="alert">Каталог сейчас недоступен.</p>
    <button type="button" class="control-button mt-3" @click="refreshCatalog()">Повторить</button>
  </div>

  <div v-else class="mt-6 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
    <div class="grid gap-5">
      <CartItems :items="items" :lines="quote?.lines" @quantity="setQuantity" />

      <section class="cart-panel" aria-labelledby="delivery-title">
        <fieldset>
          <legend id="delivery-title" class="text-xl font-extrabold">Доставка</legend>
          <div class="mt-4 grid gap-2 sm:grid-cols-2">
            <label
              v-for="option in deliveryOptions"
              :key="option.value"
              class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm transition hover:border-primary"
              :class="delivery === option.value ? 'border-primary bg-primary-60' : 'border-border'"
            >
              <input v-model="delivery" type="radio" name="delivery" :value="option.value" class="mt-0.5 h-4 w-4 accent-primary-600">
              <span>
                <span class="block font-extrabold">{{ option.label }}</span>
                <span class="money text-muted">
                  {{ option.value === 'standard' && quote?.gift ? 'Бесплатно' : money(catalogData.delivery_prices[option.value]) }}
                </span>
              </span>
            </label>
          </div>
        </fieldset>
        <p class="mt-3 text-sm text-muted">
          Стандартная доставка бесплатна от {{ money(catalogData.reward_threshold) }} после скидок.
        </p>
      </section>

      <section class="cart-panel" aria-labelledby="discounts-title">
        <h2 id="discounts-title" class="text-xl font-extrabold">Скидки</h2>
        <label class="mt-4 flex min-h-11 cursor-pointer items-center gap-3 text-sm font-bold">
          <input v-model="registered" type="checkbox" class="h-4 w-4 accent-primary-600">
          Зарегистрированный покупатель · скидка 5%
        </label>
        <form class="mt-3" @submit.prevent="applyPromo">
          <label for="promo-code" class="text-sm font-bold">Промокод</label>
          <div class="mt-1.5 flex flex-wrap gap-2">
            <input id="promo-code" v-model="promoInput" type="text" maxlength="64" autocomplete="off" class="min-h-11 min-w-0 flex-1 rounded-lg border border-border px-3 text-sm" placeholder="Например, START7">
            <button type="submit" class="min-h-11 rounded-lg bg-primary px-4 text-sm font-black text-ink transition hover:bg-[#ff7e47]">Применить</button>
            <button v-if="promoCode" type="button" class="control-button" @click="clearPromo">Сбросить</button>
          </div>
          <p v-if="promoMessage" class="mt-2 text-sm" :class="quote?.promo.status === 'applied' ? 'text-ink' : 'text-primary-600'" role="status">{{ promoMessage }}</p>
        </form>
      </section>
    </div>

    <CartSummary
      class="self-start lg:sticky lg:top-5"
      :quote="quote"
      :pending="pending"
      :error="error"
      :has-items="items.length > 0"
      @retry="retry"
    />

    <section id="catalog" class="cart-panel scroll-mt-6 lg:col-start-1" aria-labelledby="catalog-title">
      <h2 id="catalog-title" class="text-xl font-extrabold">Каталог</h2>
      <ul class="mt-3 grid gap-3 sm:grid-cols-2">
        <li v-for="product in catalogData.products" :key="product.id" class="flex flex-col rounded-xl border border-border p-3.5">
          <span class="font-extrabold">{{ product.name }}</span>
          <span class="mt-1 text-xs text-muted">{{ product.seller_name }}</span>
          <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-3">
            <span class="money text-sm font-extrabold">{{ money(product.unit_price) }}</span>
            <button
              type="button"
              class="control-button"
              :disabled="(quantities[product.id] ?? 0) >= 99"
              :aria-label="`Добавить: ${product.name}`"
              @click="setQuantity(product.id, (quantities[product.id] ?? 0) + 1)"
            >
              Добавить
            </button>
          </div>
        </li>
      </ul>
    </section>
  </div>
</template>
