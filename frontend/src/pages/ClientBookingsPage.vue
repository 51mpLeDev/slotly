<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { cancelBooking, fetchClientBookings } from '../api/booking'
import StatusBadge from '../components/StatusBadge.vue'
import UiAlert from '../components/UiAlert.vue'
import UiButton from '../components/UiButton.vue'
import UiCard from '../components/UiCard.vue'
import { useApiError } from '../composables/useApiError'
import { formatDate } from '../composables/useFormat'
import type { Booking } from '../types'

const bookings = ref<Booking[]>([])
const loading = ref(true)
const cancellingId = ref<number | null>(null)
const { error, capture, clear } = useApiError()

const upcoming = computed(() => bookings.value.filter((item) => item.status === 'confirmed' && !isPast(item)))
const past = computed(() => bookings.value.filter((item) => item.status === 'confirmed' && isPast(item)))
const cancelled = computed(() => bookings.value.filter((item) => item.status === 'cancelled'))

function isPast(booking: Booking): boolean {
  const timeZone = booking.schedule?.timezone || 'Asia/Dushanbe'
  return zonedTimeToUtcMs(booking.booking_date, booking.start_time, timeZone) < Date.now()
}

function zonedTimeToUtcMs(date: string, time: string, timeZone: string): number {
  const utcGuess = Date.parse(`${date}T${time}:00Z`)
  const asZone = new Date(new Date(utcGuess).toLocaleString('en-US', { timeZone }))
  const asUtc = new Date(new Date(utcGuess).toLocaleString('en-US', { timeZone: 'UTC' }))
  return utcGuess + (asUtc.getTime() - asZone.getTime())
}

async function load(): Promise<void> {
  bookings.value = await fetchClientBookings()
}

onMounted(async () => {
  try {
    await load()
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
})

async function onCancel(id: number): Promise<void> {
  if (!window.confirm('Отменить эту запись?')) {
    return
  }
  clear()
  cancellingId.value = id
  try {
    await cancelBooking(id)
    await load()
  } catch (err) {
    capture(err)
  } finally {
    cancellingId.value = null
  }
}
</script>

<template>
  <div class="space-y-5">
    <div>
      <h1 class="text-2xl font-semibold">Мои записи</h1>
      <p class="mt-1 text-sm text-[#5d6b7c]">Записи к разным администраторам собраны в одном кабинете.</p>
    </div>
    <UiAlert v-if="error" tone="error">{{ error }}</UiAlert>
    <p v-if="loading" class="text-sm text-[#5d6b7c]">Загрузка записей…</p>

    <UiCard v-if="!loading">
      <h2 class="mb-3 font-medium">Предстоящие</h2>
      <p v-if="upcoming.length === 0" class="text-sm text-[#5d6b7c]">Предстоящих записей нет.</p>
      <ul v-else class="divide-y divide-[#eef2f6]">
        <li v-for="booking in upcoming" :key="booking.id" class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="font-medium">{{ booking.admin?.business_name || booking.admin?.full_name }}</p>
            <p class="text-sm text-[#5d6b7c]">{{ booking.admin?.full_name }} · {{ formatDate(booking.booking_date) }}, {{ booking.start_time }}</p>
          </div>
          <div class="flex items-center gap-2">
            <StatusBadge :status="booking.status" />
            <UiButton variant="danger" :disabled="cancellingId === booking.id" @click="onCancel(booking.id)">Отменить</UiButton>
          </div>
        </li>
      </ul>
    </UiCard>

    <UiCard v-if="!loading">
      <h2 class="mb-3 font-medium">Прошедшие</h2>
      <p v-if="past.length === 0" class="text-sm text-[#5d6b7c]">Прошедших записей нет.</p>
      <ul v-else class="divide-y divide-[#eef2f6]">
        <li v-for="booking in past" :key="booking.id" class="py-3">
          <p class="font-medium">{{ booking.admin?.business_name || booking.admin?.full_name }}</p>
          <p class="text-sm text-[#5d6b7c]">{{ booking.admin?.full_name }} · {{ formatDate(booking.booking_date) }}, {{ booking.start_time }}</p>
        </li>
      </ul>
    </UiCard>

    <UiCard v-if="!loading">
      <h2 class="mb-3 font-medium">Отменённые</h2>
      <p v-if="cancelled.length === 0" class="text-sm text-[#5d6b7c]">Отменённых записей нет.</p>
      <ul v-else class="divide-y divide-[#eef2f6]">
        <li v-for="booking in cancelled" :key="booking.id" class="flex items-center justify-between py-3">
          <div>
            <p class="font-medium">{{ booking.admin?.business_name || booking.admin?.full_name }}</p>
            <p class="text-sm text-[#5d6b7c]">{{ booking.admin?.full_name }} · {{ formatDate(booking.booking_date) }}, {{ booking.start_time }}</p>
          </div>
          <StatusBadge :status="booking.status" />
        </li>
      </ul>
    </UiCard>
  </div>
</template>
