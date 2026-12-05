export default defineEventHandler((event) => {
  const { cartApiBase } = useRuntimeConfig(event)
  return proxyRequest(event, new URL('/api/v2/cart/calculate', cartApiBase).href)
})
