const RU_NATIONAL_LENGTH = 10

export function digitsOf(value: string): string {
  return value.replace(/\D+/g, '')
}

export function isForeignPhone(value: string): boolean {
  const trimmed = value.trim()
  const digits = digitsOf(value)

  if (digits.startsWith('00')) {
    return true
  }

  if (trimmed.includes('+') && digits.length > 0 && !digits.startsWith('7')) {
    return true
  }

  if (digits.length >= 12 && !digits.startsWith('7') && !digits.startsWith('8')) {
    return true
  }

  return false
}

function russianNationalDigits(value: string): string {
  let digits = digitsOf(value)

  if (digits.startsWith('7') || digits.startsWith('8')) {
    digits = digits.slice(1)
  }

  return digits.slice(0, RU_NATIONAL_LENGTH)
}

function formatRussian(national: string): string {
  if (national.length === 0) {
    return '+7'
  }

  let result = `+7 (${national.slice(0, Math.min(3, national.length))}`
  if (national.length < 3) {
    return result
  }

  result += ')'
  if (national.length === 3) {
    return result
  }

  result += ` ${national.slice(3, Math.min(6, national.length))}`
  if (national.length <= 6) {
    return result
  }

  result += `-${national.slice(6, Math.min(8, national.length))}`
  if (national.length <= 8) {
    return result
  }

  return `${result}-${national.slice(8, 10)}`
}

export function formatPhoneInput(value: string): string {
  if (!value) {
    return ''
  }

  if (isForeignPhone(value)) {
    return ''
  }

  const trimmed = value.trim()
  const digits = digitsOf(value)

  if (trimmed === '+') {
    return '+'
  }

  if (digits === '' && !trimmed.startsWith('+') && !trimmed.startsWith('7') && !trimmed.startsWith('8')) {
    return ''
  }

  return formatRussian(russianNationalDigits(value))
}

export function normalizePhone(value: string): string {
  const digits = digitsOf(value)

  if (digits === '' || isForeignPhone(value)) {
    return ''
  }

  if (digits.length === 11 && (digits.startsWith('7') || digits.startsWith('8'))) {
    return `+7${digits.slice(1)}`
  }

  if (digits.length === 10 && !digits.startsWith('0')) {
    return `+7${digits}`
  }

  return digits.startsWith('7') || digits.startsWith('8') ? `+${digits}` : `+7${digits}`
}

export function isCompletePhone(value: string): boolean {
  return /^\+7\d{10}$/.test(normalizePhone(value))
}

export function formatStoredPhone(value: string): string {
  if (!value) {
    return ''
  }

  const formatted = formatPhoneInput(value)

  return formatted || value
}

export function countDigitsBefore(value: string, caret: number): number {
  return digitsOf(value.slice(0, Math.max(0, caret))).length
}

export function caretFromDigitIndex(formatted: string, digitIndex: number): number {
  if (digitIndex <= 0) {
    return formatted.startsWith('+') ? Math.min(1, formatted.length) : 0
  }

  let seen = 0
  for (let index = 0; index < formatted.length; index += 1) {
    if (/\d/.test(formatted[index] ?? '')) {
      seen += 1
      if (seen >= digitIndex) {
        return index + 1
      }
    }
  }

  return formatted.length
}

export function removeDigitAt(value: string, digitIndex: number): string {
  const digits = digitsOf(value)
  if (digitIndex < 0 || digitIndex >= digits.length) {
    return value
  }

  return `${digits.slice(0, digitIndex)}${digits.slice(digitIndex + 1)}`
}
