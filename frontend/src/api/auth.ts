import type { ApiResponse, AuthIntent, User } from '../types'
import { normalizePhone } from '../utils/phone'
import { api, ensureCsrf, resetCsrf } from './client'

export async function sendCode(phone: string, intent: AuthIntent): Promise<string> {
  await ensureCsrf()
  const { data } = await api.post<ApiResponse<{ phone: string; test_mode: boolean }>>('/api/auth/send-code', {
    phone: normalizePhone(phone),
    intent,
  })
  return data.message
}

export async function verifyCode(payload: {
  phone: string
  code: string
  intent: AuthIntent
  first_name?: string
  last_name?: string
  business_name?: string
}): Promise<User> {
  await ensureCsrf()
  const { data } = await api.post<ApiResponse<User>>('/api/auth/verify-code', {
    ...payload,
    phone: normalizePhone(payload.phone),
  })
  return data.data
}

export async function fetchMe(): Promise<User> {
  const { data } = await api.get<ApiResponse<User>>('/api/auth/me')
  return data.data
}

export async function logout(): Promise<void> {
  await ensureCsrf()
  await api.post('/api/auth/logout')
  resetCsrf()
}
