<template>
  <div class="min-h-screen bg-canvas">
    <header class="border-b border-border bg-white">
      <div class="page-width flex h-[68px] items-center justify-between gap-4">
        <NuxtLink to="/" class="flex items-center gap-3 text-lg font-extrabold tracking-tight text-ink">
          <span class="grid h-9 w-9 place-items-center rounded-lg bg-primary text-base font-black" aria-hidden="true">СФ</span>
          Спорт Формула
        </NuxtLink>
        <a href="#catalog" class="rounded-md text-sm font-bold text-muted hover:text-primary-600">Каталог</a>
      </div>
    </header>
    <main class="page-width pb-16 pt-9 sm:pt-12">
      <slot />
    </main>
  </div>
</template>
