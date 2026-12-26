export function formatDate(value: string): string {
  return new Intl.DateTimeFormat('ru-RU', {
    weekday: 'short',
    day: 'numeric',
    month: 'long',
  }).format(new Date(`${value}T00:00:00`))
}

export function slotsLabel(count: number): string {
  const mod10 = count % 10
  const mod100 = count % 100
  if (mod10 === 1 && mod100 !== 11) {
    return `${count} свободный слот`
  }
  if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
    return `${count} свободных слота`
  }
  return `${count} свободных слотов`
}

export function publicBookingUrl(slug: string): string {
  return `${window.location.origin}/booking/${slug}`
}

export function statusLabel(status: string): string {
  if (status === 'cancelled') {
    return 'Отменена'
  }
  return 'Подтверждена'
}

export const weekDays = [
  { id: 1, label: 'Пн' },
  { id: 2, label: 'Вт' },
  { id: 3, label: 'Ср' },
  { id: 4, label: 'Чт' },
  { id: 5, label: 'Пт' },
  { id: 6, label: 'Сб' },
  { id: 7, label: 'Вс' },
]
