<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import UiButton from '../components/UiButton.vue'

const auth = useAuthStore()
const router = useRouter()

const links = computed(() => {
  if (auth.isAdmin) {
    return [
      { to: '/dashboard', label: 'Обзор' },
      { to: '/dashboard/schedule', label: 'Расписание' },
      { to: '/dashboard/bookings', label: 'Записи' },
    ]
  }

  if (auth.isClient) {
    return [{ to: '/client/bookings', label: 'Мои записи' }]
  }

  return [
    { to: '/login', label: 'Войти' },
    { to: '/register', label: 'Регистрация' },
  ]
})

async function onLogout(): Promise<void> {
  await auth.logout()
  await router.push('/login')
}
</script>

<template>
  <div class="min-h-screen">
    <header class="border-b border-[#e4e9f0] bg-white">
      <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
        <RouterLink to="/" class="text-lg font-semibold tracking-tight text-[#1c2430]">
          Slotly
        </RouterLink>
        <nav class="flex flex-wrap items-center gap-2">
          <RouterLink
            v-for="link in links"
            :key="link.to"
            :to="link.to"
            class="rounded-lg px-3 py-2 text-sm text-[#415066] hover:bg-[#f4f7f8]"
            active-class="bg-[#eef6f3] text-[#185646]"
          >
            {{ link.label }}
          </RouterLink>
          <UiButton v-if="auth.isAuthenticated" variant="secondary" @click="onLogout">
            Выйти
          </UiButton>
        </nav>
      </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-6">
      <slot />
    </main>
  </div>
</template>
