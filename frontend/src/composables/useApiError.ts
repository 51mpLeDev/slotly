import { ref } from 'vue'
import { apiErrorMessage } from '../api/client'

export function useApiError() {
  const error = ref('')

  function capture(err: unknown, fallback?: string): void {
    error.value = apiErrorMessage(err, fallback)
  }

  function clear(): void {
    error.value = ''
  }

  return { error, capture, clear }
}
