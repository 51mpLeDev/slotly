<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { sendCode, verifyCode } from '../api/auth'
import UiAlert from '../components/UiAlert.vue'
import UiButton from '../components/UiButton.vue'
import UiCard from '../components/UiCard.vue'
import PhoneInput from '../components/PhoneInput.vue'
import UiInput from '../components/UiInput.vue'
import { useApiError } from '../composables/useApiError'
import { useAuthStore } from '../stores/auth'

const firstName = ref('')
const lastName = ref('')
const phone = ref('')
const businessName = ref('')
const code = ref('')
const codeSent = ref(false)
const loading = ref(false)
const info = ref('')
const { error, capture, clear } = useApiError()
const auth = useAuthStore()
const router = useRouter()

async function onSend(): Promise<void> {
  clear()
  loading.value = true
  try {
    info.value = await sendCode(phone.value, 'register_admin')
    codeSent.value = true
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
}

async function onVerify(): Promise<void> {
  clear()
  loading.value = true
  try {
    const user = await verifyCode({
      phone: phone.value,
      code: code.value,
      intent: 'register_admin',
      first_name: firstName.value,
      last_name: lastName.value,
      business_name: businessName.value || undefined,
    })
    auth.setUser(user)
    await router.push('/dashboard/schedule')
  } catch (err) {
    capture(err)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-md">
    <h1 class="mb-2 text-2xl font-semibold">Регистрация администратора</h1>
    <p class="mb-5 text-sm text-[#5d6b7c]">Создайте кабинет, чтобы настроить расписание и принимать записи.</p>
    <UiCard>
      <form class="space-y-4" @submit.prevent="codeSent ? onVerify() : onSend()">
        <div class="grid gap-4 sm:grid-cols-2">
          <UiInput v-model="firstName" label="Имя" required />
          <UiInput v-model="lastName" label="Фамилия" required />
        </div>
        <PhoneInput v-model="phone" label="Номер телефона" required />
        <UiInput v-model="businessName" label="Название бизнеса" placeholder="Необязательно" />
        <UiInput v-if="codeSent" v-model="code" label="Код подтверждения" placeholder="0000" required />
        <UiAlert v-if="error" tone="error">{{ error }}</UiAlert>
        <UiAlert v-else-if="info" tone="info">{{ info }}</UiAlert>
        <UiButton type="submit" block :disabled="loading">
          {{ codeSent ? 'Подтвердить и войти' : 'Получить код' }}
        </UiButton>
      </form>
    </UiCard>
  </div>
</template>
