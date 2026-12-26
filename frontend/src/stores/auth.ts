import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { fetchMe, logout as logoutRequest } from '../api/auth'
import type { User } from '../types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const ready = ref(false)

  const isAuthenticated = computed(() => user.value !== null)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isClient = computed(() => user.value?.role === 'client')

  async function loadUser(): Promise<void> {
    try {
      user.value = await fetchMe()
    } catch {
      user.value = null
    } finally {
      ready.value = true
    }
  }

  function setUser(next: User | null): void {
    user.value = next
    ready.value = true
  }

  async function logout(): Promise<void> {
    try {
      await logoutRequest()
    } finally {
      user.value = null
    }
  }

  return {
    user,
    ready,
    isAuthenticated,
    isAdmin,
    isClient,
    loadUser,
    setUser,
    logout,
  }
})
