import type { CartQuote, Catalog, QuoteRequest } from '~/types/cart'

export function useCartRequests() {
  const request = useRequestFetch()

  return {
    getCatalog: () => request<Catalog>('/api/v2/cart/catalog'),
    calculate: (body: QuoteRequest, signal: AbortSignal) =>
      request<CartQuote>('/api/v2/cart/calculate', { method: 'POST', body, signal }),
  }
}
