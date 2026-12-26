import axios, { AxiosError } from 'axios'
import type { ApiResponse } from '../types'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

let csrfReady = false

export async function ensureCsrf(): Promise<void> {
  if (csrfReady) {
    return
  }

  await api.get('/sanctum/csrf-cookie')
  csrfReady = true
}

export function resetCsrf(): void {
  csrfReady = false
}

export function apiErrorMessage(error: unknown, fallback = 'Не удалось выполнить запрос.'): string {
  if (!axios.isAxiosError(error)) {
    return fallback
  }

  const axiosError = error as AxiosError<ApiResponse<unknown>>
  const payload = axiosError.response?.data
  const firstFieldError = payload?.errors ? Object.values(payload.errors)[0]?.[0] : undefined

  return firstFieldError || payload?.message || fallback
}

export function apiFieldErrors(error: unknown): Record<string, string[]> {
  if (!axios.isAxiosError(error)) {
    return {}
  }

  return (error as AxiosError<ApiResponse<unknown>>).response?.data?.errors ?? {}
}
