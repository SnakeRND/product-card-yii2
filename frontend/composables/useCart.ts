import { useCartRequests } from '~/api/useCartRequests'
import type { CartQuote, DeliveryMethod } from '~/types/cart'

export function useCart() {
  const requests = useCartRequests()
  const catalog = useAsyncData('cart-catalog', requests.getCatalog)
  const quantities = ref<Record<string, number>>({ 'whey-vanilla': 1, shaker: 1 })
  const registered = ref(false)
  const delivery = ref<DeliveryMethod>('standard')
  const promoCode = ref('')
  const retryCount = ref(0)
  const quote = shallowRef<CartQuote>()
  const pending = ref(true)
  const error = ref('')
  const items = computed(() => catalog.data.value?.products.flatMap((product) => {
    const quantity = quantities.value[product.id] ?? 0
    return quantity > 0 ? [{ product, quantity }] : []
  }) ?? [])

  function setQuantity(id: string, quantity: number) {
    quantities.value = { ...quantities.value, [id]: Math.min(Math.max(0, quantity), 99) }
  }

  let stopUpdates: (() => void) | undefined
  onMounted(() => {
    stopUpdates = watch([items, registered, delivery, promoCode, retryCount], async (_, __, onCleanup) => {
      quote.value = undefined
      error.value = ''
      pending.value = items.value.length > 0
      if (!pending.value) return

      const controller = new AbortController()
      onCleanup(() => controller.abort())
      try {
        const result = await requests.calculate({
          items: items.value.map(({ product, quantity }) => ({ product_id: product.id, quantity })),
          registered: registered.value,
          delivery_method: delivery.value,
          promo_code: promoCode.value || undefined,
        }, controller.signal)
        if (!controller.signal.aborted) quote.value = result
      } catch {
        if (!controller.signal.aborted) error.value = 'Не удалось рассчитать корзину. Попробуйте ещё раз.'
      } finally {
        if (!controller.signal.aborted) pending.value = false
      }
    }, { immediate: true })
  })
  onBeforeUnmount(() => stopUpdates?.())

  return {
    catalog,
    items,
    quantities,
    setQuantity,
    registered,
    delivery,
    promoCode,
    quote,
    pending,
    error,
    retry: () => { retryCount.value += 1 },
  }
}
