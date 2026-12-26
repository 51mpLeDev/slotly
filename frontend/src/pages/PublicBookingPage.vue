<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { sendCode, verifyCode } from '../api/auth'
import { bookSlot, fetchAvailability, fetchPublicProfile } from '../api/booking'
import UiAlert from '../components/UiAlert.vue'
import UiButton from '../components/UiButton.vue'
import UiCard from '../components/UiCard.vue'
import PhoneInput from '../components/PhoneInput.vue'
import UiInput from '../components/UiInput.vue'
import { useApiError } from '../composables/useApiError'
import { formatDate, slotsLabel } from '../composables/useFormat'
import { formatStoredPhone } from '../utils/phone'
import { useAuthStore } from '../stores/auth'
import type { AvailabilityDay, PublicProfile, Slot } from '../types'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const slug = computed(() => String(route.params.slug))

const profile = ref<PublicProfile | null>(null)
const dates = ref<AvailabilityDay[]>([])
const selectedDate = ref('')
const selectedSlot = ref<Slot | null>(null)
const firstName = ref('')
const lastName = ref('')
const phone = ref('')
const code = ref('')
const step = ref(1)
const loading = ref(false)
const pageLoading = ref(true)
const success = ref('')
const { error, capture, clear } = useApiError()

const slotsForDate = computed(() => dates.value.find((day) => day.date === selectedDate.value)?.slots ?? [])

async function load(): Promise<void> {
  profile.value = await fetchPublicProfile(slug.value)
  const availability = await fetchAvailability(slug.value)
  dates.value = availability.dates
}

onMounted(async () => {
  try {
    await load()
    if (auth.user?.role === 'client') {
      firstName.value = auth.user.first_name
      lastName.value = auth.user.last_name
      phone.value = formatStoredPhone(auth.user.phone)
    }
  } catch (err) {
    capture(err, 'Страница записи недоступна.')
  } finally {
    pageLoading.value = false
  }
})

function chooseDate(date: string): void {
  selectedDate.value = date
  selectedSlot.value = null
  step.value = 2
}

function chooseSlot(slot: Slot): void {
  selectedSlot.value = slot
  step.value = auth.isClient ? 6 : 3
}

async function submitIdentity(): Promise<void> {
  clear()
  if (!firstName.value || !lastName.value) {
    return
  }
  step.value = 4
}

async function sendBookingCode(): Promise<void> {
  clear()
  loading.value = true
  try {
    await sendCode(phone.value, 'booking')
    step.value = 5
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
}

async function confirmCode(): Promise<void> {
  clear()
  loading.value = true
  try {
    const user = await verifyCode({
      phone: phone.value,
      code: code.value,
      intent: 'booking',
      first_name: firstName.value,
      last_name: lastName.value,
    })
    auth.setUser(user)
    step.value = 6
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
}

async function bookAgain(): Promise<void> {
  success.value = ''
  selectedDate.value = ''
  selectedSlot.value = null
  step.value = 1
  await load()
}

async function confirmBooking(): Promise<void> {
  if (!selectedSlot.value) {
    return
  }
  clear()
  loading.value = true
  try {
    await bookSlot(slug.value, selectedSlot.value.date, selectedSlot.value.start_time)
    success.value = 'Вы успешно записаны.'
    await load()
  } catch (err) {
    capture(err)
    await load()
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-2xl space-y-5">
    <div v-if="profile">
      <p class="text-sm text-[#5d6b7c]">{{ profile.admin_name }}</p>
      <h1 class="text-2xl font-semibold">{{ profile.business_name || 'Онлайн-запись' }}</h1>
      <p class="mt-1 text-sm text-[#5d6b7c]">
        {{ profile.booking_type === 'group' ? `Групповая запись, до ${profile.max_participants} человек` : 'Индивидуальная запись' }}
      </p>
    </div>

    <p v-if="pageLoading" class="text-sm text-[#5d6b7c]">Загрузка доступных дат…</p>
    <UiAlert v-if="error" tone="error">{{ error }}</UiAlert>
    <UiAlert v-if="success" tone="success">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <span>{{ success }}</span>
        <span class="flex gap-3">
          <button class="underline" type="button" @click="router.push('/client/bookings')">Открыть мои записи</button>
          <button class="underline" type="button" @click="bookAgain">Записаться ещё</button>
        </span>
      </div>
    </UiAlert>

    <UiCard v-if="!success && !pageLoading">
      <p class="mb-4 text-sm text-[#5d6b7c]">Шаг {{ Math.min(step, 6) }} из 6</p>

      <div v-if="step === 1">
        <h2 class="mb-3 font-medium">Выберите дату</h2>
        <p v-if="dates.length === 0" class="text-sm text-[#5d6b7c]">Свободных дат сейчас нет.</p>
        <div class="grid gap-2 sm:grid-cols-2">
          <button
            v-for="day in dates"
            :key="day.date"
            type="button"
            class="rounded-xl border border-[#d7dee8] px-3 py-3 text-left text-sm hover:border-[#1f6f5b]"
            @click="chooseDate(day.date)"
          >
            {{ formatDate(day.date) }}
            <span class="mt-1 block text-[#5d6b7c]">{{ slotsLabel(day.slots.length) }}</span>
          </button>
        </div>
      </div>

      <div v-else-if="step === 2">
        <h2 class="mb-3 font-medium">Выберите время</h2>
        <div class="grid gap-2 sm:grid-cols-3">
          <button
            v-for="slot in slotsForDate"
            :key="slot.start_time"
            type="button"
            class="rounded-xl border border-[#d7dee8] px-3 py-3 text-left text-sm hover:border-[#1f6f5b]"
            @click="chooseSlot(slot)"
          >
            {{ slot.start_time }}–{{ slot.end_time }}
            <span v-if="profile?.booking_type === 'group'" class="mt-1 block text-[#5d6b7c]">
              Свободно мест: {{ slot.remaining }}
            </span>
          </button>
        </div>
        <UiButton class="mt-4" variant="secondary" @click="step = 1">Назад</UiButton>
      </div>

      <form v-else-if="step === 3" class="space-y-4" @submit.prevent="submitIdentity">
        <h2 class="font-medium">Ваши данные</h2>
        <UiInput v-model="firstName" label="Имя" required />
        <UiInput v-model="lastName" label="Фамилия" required />
        <div class="flex gap-2">
          <UiButton variant="secondary" @click="step = 2">Назад</UiButton>
          <UiButton type="submit">Далее</UiButton>
        </div>
      </form>

      <form v-else-if="step === 4" class="space-y-4" @submit.prevent="sendBookingCode">
        <h2 class="font-medium">Номер телефона</h2>
        <PhoneInput v-model="phone" label="Телефон" required />
        <div class="flex gap-2">
          <UiButton variant="secondary" @click="step = 3">Назад</UiButton>
          <UiButton type="submit" :disabled="loading">Получить код</UiButton>
        </div>
      </form>

      <form v-else-if="step === 5" class="space-y-4" @submit.prevent="confirmCode">
        <h2 class="font-medium">Подтверждение телефона</h2>
        <p class="text-sm text-[#5d6b7c]">В тестовом режиме введите код 0000.</p>
        <PhoneInput v-model="phone" label="Телефон" disabled />
        <UiInput v-model="code" label="Код" placeholder="0000" required />
        <div class="flex gap-2">
          <UiButton variant="secondary" @click="step = 4">Назад</UiButton>
          <UiButton type="submit" :disabled="loading">Подтвердить</UiButton>
        </div>
      </form>

      <div v-else class="space-y-4">
        <h2 class="font-medium">Подтверждение записи</h2>
        <p class="text-sm text-[#5d6b7c]">
          {{ selectedSlot ? `${formatDate(selectedSlot.date)}, ${selectedSlot.start_time}–${selectedSlot.end_time}` : '' }}
        </p>
        <p class="text-sm">{{ firstName }} {{ lastName }} · {{ formatStoredPhone(phone) }}</p>
        <UiButton :disabled="loading" @click="confirmBooking">Записаться</UiButton>
      </div>
    </UiCard>
  </div>
</template>
