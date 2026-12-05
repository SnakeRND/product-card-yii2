<script setup lang="ts">
import type { CartLine, CatalogProduct } from '~/types/cart'

const props = defineProps<{
  items: { product: CatalogProduct; quantity: number }[]
  lines?: CartLine[]
}>()

const emit = defineEmits<{ quantity: [id: string, value: number] }>()
const money = useMoneyFormat()
const totalsById = computed(() => new Map(props.lines?.map(line => [line.product_id, line])))
</script>

<template>
  <section class="cart-panel" aria-labelledby="items-title">
    <h2 id="items-title" class="text-xl font-extrabold">Товары</h2>
    <p v-if="items.length === 0" class="mt-4 text-sm text-muted">
      Корзина пуста. Выберите товары в каталоге ниже.
    </p>
    <ul v-else class="mt-2 divide-y divide-border">
      <li v-for="{ product, quantity } in items" :key="product.id" class="grid gap-3 py-4 last:pb-0 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
        <div>
          <p class="font-extrabold">{{ product.name }}</p>
          <p class="mt-0.5 text-sm text-muted">{{ product.seller_name }} · {{ money(product.unit_price) }} за шт.</p>
          <button
            type="button"
            class="mt-2 min-h-8 rounded px-1 text-sm font-bold text-muted hover:text-primary-600"
            :aria-label="`Удалить: ${product.name}`"
            @click="emit('quantity', product.id, 0)"
          >
            Удалить
          </button>
        </div>
        <div class="flex items-center justify-between gap-5">
          <div class="flex items-center gap-1">
            <button type="button" class="control-button w-11" :aria-label="`Уменьшить количество: ${product.name}`" @click="emit('quantity', product.id, quantity - 1)">−</button>
            <span class="min-w-7 text-center font-extrabold tabular-nums" :aria-label="`Количество: ${quantity}`">{{ quantity }}</span>
            <button type="button" class="control-button w-11" :disabled="quantity === 99" :aria-label="`Увеличить количество: ${product.name}`" @click="emit('quantity', product.id, quantity + 1)">+</button>
          </div>
          <div class="min-w-[6.25rem] text-right">
            <template v-if="totalsById.has(product.id)">
              <s v-if="totalsById.get(product.id)?.discount" class="money block text-xs text-muted">
                {{ money(totalsById.get(product.id)!.original_subtotal) }}
              </s>
              <span class="money text-lg font-extrabold">{{ money(totalsById.get(product.id)!.subtotal) }}</span>
            </template>
            <span v-else class="text-muted" aria-label="Сумма рассчитывается">—</span>
          </div>
        </div>
      </li>
    </ul>
  </section>
</template>
