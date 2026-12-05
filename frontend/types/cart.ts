export type DeliveryMethod = 'standard' | 'express'

export interface CatalogProduct {
  id: string
  name: string
  unit_price: number
  seller_name: string
}

export interface Catalog {
  products: CatalogProduct[]
  reward_threshold: number
  gift: string
  delivery_prices: Record<DeliveryMethod, number>
}

export interface QuoteRequest {
  items: { product_id: string; quantity: number }[]
  registered: boolean
  delivery_method: DeliveryMethod
  promo_code?: string
}

export interface CartLine {
  product_id: string
  quantity: number
  original_subtotal: number
  category_discount_percent: number
  subtotal: number
  discount: number
}

export interface Payment {
  seller_id: string
  seller_name: string
  amount: number
}

export interface CartQuote {
  lines: CartLine[]
  registered_discount_percent: number
  promo: {
    status: 'not_provided' | 'applied' | 'unknown' | 'inactive' | 'minimum_not_met'
    discount_percent: number
    minimum_subtotal: number
  }
  subtotal: number
  delivery: { method: DeliveryMethod; price: number }
  gift: string | null
  payments: Payment[]
  total: number
}
