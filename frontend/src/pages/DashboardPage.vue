<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { fetchDashboard } from '../api/admin'
import StatusBadge from '../components/StatusBadge.vue'
import UiAlert from '../components/UiAlert.vue'
import UiButton from '../components/UiButton.vue'
import UiCard from '../components/UiCard.vue'
import { useApiError } from '../composables/useApiError'
import { formatDate, publicBookingUrl } from '../composables/useFormat'
import type { DashboardData } from '../types'

const data = ref<DashboardData | null>(null)
const loading = ref(true)
const copied = ref(false)
const shareUrl = computed(() => data.value?.schedule?.public_slug ? publicBookingUrl(data.value.schedule.public_slug) : '')
const { error, capture } = useApiError()

onMounted(async () => {
  try {
    data.value = await fetchDashboard()
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
})

async function copyLink(): Promise<void> {
  if (!shareUrl.value) {
    return
  }
  await navigator.clipboard.writeText(shareUrl.value)
  copied.value = true
}
</script>

<template>
  <div class="space-y-5">
    <div>
      <h1 class="text-2xl font-semibold">Панель администратора</h1>
      <p class="mt-1 text-sm text-[#5d6b7c]">Сводка по записям, свободным местам и публичной ссылке.</p>
    </div>

    <UiAlert v-if="error" tone="error">{{ error }}</UiAlert>
    <p v-if="loading" class="text-sm text-[#5d6b7c]">Загрузка панели…</p>

    <div v-if="data" class="grid gap-4 md:grid-cols-3">
      <UiCard>
        <p class="text-sm text-[#5d6b7c]">Подтверждённые записи</p>
        <p class="mt-2 text-3xl font-semibold">{{ data.bookings_count }}</p>
      </UiCard>
      <UiCard>
        <p class="text-sm text-[#5d6b7c]">Свободные места</p>
        <p class="mt-2 text-3xl font-semibold">{{ data.free_seats }}</p>
      </UiCard>
      <UiCard>
        <p class="text-sm text-[#5d6b7c]">Расписание</p>
        <p class="mt-2 text-lg font-medium">
          {{ data.schedule ? `${data.schedule.start_time}–${data.schedule.end_time}` : 'Ещё не настроено' }}
        </p>
        <RouterLink to="/dashboard/schedule" class="mt-3 inline-block text-sm text-[#1f6f5b]">Настроить</RouterLink>
      </UiCard>
    </div>

    <UiCard v-if="data">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="font-medium">Публичная ссылка</h2>
          <p class="mt-1 break-all text-sm text-[#5d6b7c]">
            {{ shareUrl || 'Ссылка появится после сохранения расписания.' }}
          </p>
        </div>
        <UiButton v-if="shareUrl" variant="secondary" @click="copyLink">
          {{ copied ? 'Скопировано' : 'Скопировать' }}
        </UiButton>
      </div>
    </UiCard>

    <UiCard v-if="data">
      <h2 class="mb-4 font-medium">Ближайшие записи</h2>
      <p v-if="data.upcoming_bookings.length === 0" class="text-sm text-[#5d6b7c]">Ближайших записей пока нет.</p>
      <ul v-else class="divide-y divide-[#eef2f6]">
        <li v-for="booking in data.upcoming_bookings" :key="booking.id" class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="font-medium">{{ booking.client?.full_name }}</p>
            <p class="text-sm text-[#5d6b7c]">{{ formatDate(booking.booking_date) }}, {{ booking.start_time }}–{{ booking.end_time }}</p>
          </div>
          <StatusBadge :status="booking.status" />
        </li>
      </ul>
    </UiCard>
  </div>
</template>
