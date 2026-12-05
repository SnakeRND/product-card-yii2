export default defineNuxtConfig({
  modules: ['@nuxtjs/tailwindcss'],
  css: ['~/assets/css/cart.css'],
  devtools: { enabled: false },
  runtimeConfig: {
    cartApiBase: 'http://127.0.0.1:8080',
  },
  app: {
    head: {
      htmlAttrs: { lang: 'ru' },
      title: 'Корзина · Спорт Формула',
      meta: [{ name: 'description', content: 'Корзина магазина спортивного питания и мерча.' }],
    },
  },
})
