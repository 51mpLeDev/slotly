<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { fetchAdminBookings } from '../api/admin'
import StatusBadge from '../components/StatusBadge.vue'
import UiAlert from '../components/UiAlert.vue'
import UiCard from '../components/UiCard.vue'
import { useApiError } from '../composables/useApiError'
import { formatDate } from '../composables/useFormat'
import { formatStoredPhone } from '../utils/phone'
import type { Booking } from '../types'

const bookings = ref<Booking[]>([])
const loading = ref(true)
const { error, capture } = useApiError()

onMounted(async () => {
  try {
    bookings.value = await fetchAdminBookings()
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="space-y-5">
    <div>
      <h1 class="text-2xl font-semibold">Записи клиентов</h1>
      <p class="mt-1 text-sm text-[#5d6b7c]">Все бронирования, включая отменённые.</p>
    </div>
    <UiAlert v-if="error" tone="error">{{ error }}</UiAlert>
    <p v-if="loading" class="text-sm text-[#5d6b7c]">Загрузка записей…</p>
    <UiCard v-if="!loading">
      <p v-if="bookings.length === 0" class="text-sm text-[#5d6b7c]">Записей пока нет.</p>
      <ul v-else class="divide-y divide-[#eef2f6]">
        <li v-for="booking in bookings" :key="booking.id" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="font-medium">{{ booking.client?.full_name }} · {{ formatStoredPhone(booking.client?.phone ?? '') }}</p>
            <p class="text-sm text-[#5d6b7c]">{{ formatDate(booking.booking_date) }}, {{ booking.start_time }}–{{ booking.end_time }}</p>
          </div>
          <StatusBadge :status="booking.status" />
        </li>
      </ul>
    </UiCard>
  </div>
</template>
