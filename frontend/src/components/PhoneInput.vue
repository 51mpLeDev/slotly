<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import {
  caretFromDigitIndex,
  countDigitsBefore,
  digitsOf,
  formatPhoneInput,
  isForeignPhone,
  removeDigitAt,
} from '../utils/phone'

const props = withDefaults(defineProps<{
  modelValue: string
  label: string
  required?: boolean
  disabled?: boolean
  placeholder?: string
}>(), {
  required: false,
  disabled: false,
  placeholder: '+7 (999) 999-99-99',
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const inputRef = ref<HTMLInputElement | null>(null)
const display = ref(formatPhoneInput(props.modelValue) || (props.modelValue && !isForeignPhone(props.modelValue) ? props.modelValue : ''))

watch(() => props.modelValue, (value) => {
  const formatted = formatPhoneInput(value)
  if (formatted !== display.value) {
    display.value = formatted
  }
})

function applyValue(raw: string, digitIndex: number): void {
  if (isForeignPhone(raw)) {
    const input = inputRef.value
    if (input) {
      input.value = display.value
    }
    return
  }

  const formatted = formatPhoneInput(raw)
  display.value = formatted
  emit('update:modelValue', formatted)

  void nextTick(() => {
    const input = inputRef.value
    if (!input) {
      return
    }
    const caret = caretFromDigitIndex(formatted, digitIndex)
    input.setSelectionRange(caret, caret)
  })
}

function onFocus(): void {
  if (props.disabled || display.value !== '') {
    return
  }
  applyValue('+7', 1)
}

function onBlur(): void {
  if (display.value === '+') {
    display.value = ''
    emit('update:modelValue', '')
  }
}

function onInput(event: Event): void {
  const input = event.target as HTMLInputElement
  const digitIndex = countDigitsBefore(input.value, input.selectionStart ?? input.value.length)
  applyValue(input.value, digitIndex)
}

function onPaste(event: ClipboardEvent): void {
  event.preventDefault()
  const pasted = event.clipboardData?.getData('text') ?? ''
  if (isForeignPhone(pasted)) {
    return
  }
  applyValue(pasted, digitsOf(pasted).length)
}

function onKeydown(event: KeyboardEvent): void {
  const input = inputRef.value
  if (!input || props.disabled) {
    return
  }

  const start = input.selectionStart ?? 0
  const end = input.selectionEnd ?? 0
  if (start !== end) {
    return
  }

  if (event.key === 'Backspace' && start > 0) {
    const previous = input.value[start - 1] ?? ''
    if (/\D/.test(previous)) {
      event.preventDefault()
      const digitIndex = countDigitsBefore(input.value, start)
      if (digitIndex === 0) {
        applyValue(input.value.slice(0, start - 1) + input.value.slice(start), 0)
        return
      }
      const next = removeDigitAt(input.value, digitIndex - 1)
      applyValue(next, Math.max(digitIndex - 1, 0))
    }
  }

  if (event.key === 'Delete' && start < input.value.length) {
    const current = input.value[start] ?? ''
    if (/\D/.test(current)) {
      event.preventDefault()
      const digitIndex = countDigitsBefore(input.value, start)
      const digits = digitsOf(input.value)
      if (digitIndex >= digits.length) {
        applyValue(input.value.slice(0, start) + input.value.slice(start + 1), digitIndex)
        return
      }
      const next = removeDigitAt(input.value, digitIndex)
      applyValue(next, digitIndex)
    }
  }
}
</script>

<template>
  <label class="block">
    <span class="mb-1.5 block text-sm font-medium text-[#1c2430]">{{ label }}</span>
    <input
      ref="inputRef"
      :value="display"
      type="tel"
      inputmode="tel"
      autocomplete="tel"
      name="phone"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      maxlength="18"
      class="w-full rounded-xl border border-[#d7dee8] bg-white px-3 py-2.5 text-base outline-none ring-[#1f6f5b] focus:ring-2 disabled:bg-[#f4f7f8] disabled:text-[#5d6b7c]"
      @focus="onFocus"
      @click="onFocus"
      @blur="onBlur"
      @input="onInput"
      @paste="onPaste"
      @keydown="onKeydown"
    >
    <span class="mt-1 block text-xs text-[#5d6b7c]">Только российский номер +7</span>
  </label>
</template>
