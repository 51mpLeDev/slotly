<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { fetchSchedule, saveSchedule } from '../api/admin'
import UiAlert from '../components/UiAlert.vue'
import UiButton from '../components/UiButton.vue'
import UiCard from '../components/UiCard.vue'
import UiInput from '../components/UiInput.vue'
import { useApiError } from '../composables/useApiError'
import { publicBookingUrl, weekDays } from '../composables/useFormat'
import type { BookingType } from '../types'

const exists = ref(false)
const workingDays = ref<number[]>([1, 2, 3, 4, 5])
const startTime = ref('09:00')
const endTime = ref('18:00')
const bookingType = ref<BookingType>('individual')
const maxParticipants = ref('3')
const publicUrl = ref('')
const saved = ref('')
const loading = ref(false)
const pageLoading = ref(true)
const { error, capture, clear } = useApiError()

onMounted(async () => {
  try {
    const schedule = await fetchSchedule()
    if (!schedule) {
      return
    }
    exists.value = true
    workingDays.value = schedule.working_days
    startTime.value = schedule.start_time
    endTime.value = schedule.end_time
    bookingType.value = schedule.booking_type
    maxParticipants.value = String(schedule.max_participants)
    publicUrl.value = publicBookingUrl(schedule.public_slug)
  } catch (err) {
    capture(err)
  } finally {
    pageLoading.value = false
  }
})

function toggleDay(day: number): void {
  if (workingDays.value.includes(day)) {
    workingDays.value = workingDays.value.filter((item) => item !== day)
    return
  }
  workingDays.value = [...workingDays.value, day].sort((a, b) => a - b)
}

async function onSave(): Promise<void> {
  clear()
  saved.value = ''
  loading.value = true
  try {
    const schedule = await saveSchedule({
      working_days: workingDays.value,
      start_time: startTime.value,
      end_time: endTime.value,
      booking_type: bookingType.value,
      max_participants: bookingType.value === 'group' ? Number(maxParticipants.value) : 1,
      timezone: 'Asia/Dushanbe',
    }, exists.value)
    exists.value = true
    publicUrl.value = publicBookingUrl(schedule.public_slug)
    saved.value = 'Расписание сохранено.'
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-2xl space-y-5">
    <div>
      <h1 class="text-2xl font-semibold">Настройка расписания</h1>
      <p class="mt-1 text-sm text-[#5d6b7c]">Слоты формируются сервером с шагом 60 минут.</p>
    </div>

    <p v-if="pageLoading" class="text-sm text-[#5d6b7c]">Загрузка расписания…</p>
    <UiCard v-if="!pageLoading">
      <form class="space-y-5" @submit.prevent="onSave">
        <div>
          <p class="mb-2 text-sm font-medium">Рабочие дни</p>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="day in weekDays"
              :key="day.id"
              type="button"
              class="rounded-xl border px-3 py-2 text-sm"
              :class="workingDays.includes(day.id) ? 'border-[#1f6f5b] bg-[#eef6f3] text-[#185646]' : 'border-[#d7dee8] bg-white'"
              @click="toggleDay(day.id)"
            >
              {{ day.label }}
            </button>
          </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <UiInput v-model="startTime" label="Начало рабочего дня" type="time" required />
          <UiInput v-model="endTime" label="Окончание рабочего дня" type="time" required />
        </div>

        <div>
          <p class="mb-2 text-sm font-medium">Формат записи</p>
          <div class="grid gap-2 sm:grid-cols-2">
            <button
              type="button"
              class="rounded-xl border px-3 py-3 text-left text-sm"
              :class="bookingType === 'individual' ? 'border-[#1f6f5b] bg-[#eef6f3]' : 'border-[#d7dee8]'"
              @click="bookingType = 'individual'"
            >
              Индивидуальная<br>
              <span class="text-[#5d6b7c]">Один клиент на слот</span>
            </button>
            <button
              type="button"
              class="rounded-xl border px-3 py-3 text-left text-sm"
              :class="bookingType === 'group' ? 'border-[#1f6f5b] bg-[#eef6f3]' : 'border-[#d7dee8]'"
              @click="bookingType = 'group'"
            >
              Групповая<br>
              <span class="text-[#5d6b7c]">Несколько клиентов на слот</span>
            </button>
          </div>
        </div>

        <UiInput
          v-if="bookingType === 'group'"
          v-model="maxParticipants"
          label="Максимум участников"
          type="number"
          required
        />

        <UiAlert v-if="error" tone="error">{{ error }}</UiAlert>
        <UiAlert v-else-if="saved" tone="success">{{ saved }}</UiAlert>
        <p v-if="publicUrl" class="break-all text-sm text-[#5d6b7c]">Публичная ссылка: {{ publicUrl }}</p>
        <UiButton type="submit" :disabled="loading">Сохранить</UiButton>
      </form>
    </UiCard>
  </div>
</template>
