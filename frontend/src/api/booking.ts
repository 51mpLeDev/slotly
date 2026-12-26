import type { ApiResponse, AvailabilityDay, Booking, PublicProfile } from '../types'
import { api, ensureCsrf } from './client'

export async function fetchPublicProfile(slug: string): Promise<PublicProfile> {
  const { data } = await api.get<ApiResponse<PublicProfile>>(`/api/public/${slug}`)
  return data.data
}

export async function fetchAvailability(slug: string): Promise<{
  booking_type: PublicProfile['booking_type']
  max_participants: number
  dates: AvailabilityDay[]
}> {
  const { data } = await api.get<ApiResponse<{
    booking_type: PublicProfile['booking_type']
    max_participants: number
    dates: AvailabilityDay[]
  }>>(`/api/public/${slug}/availability`)
  return data.data
}

export async function bookSlot(slug: string, date: string, startTime: string): Promise<Booking> {
  await ensureCsrf()
  const { data } = await api.post<ApiResponse<Booking>>(`/api/public/${slug}/book`, {
    date,
    start_time: startTime,
  })
  return data.data
}

export async function fetchClientBookings(): Promise<Booking[]> {
  const { data } = await api.get<ApiResponse<Booking[]>>('/api/client/bookings')
  return data.data
}

export async function cancelBooking(id: number): Promise<Booking> {
  await ensureCsrf()
  const { data } = await api.post<ApiResponse<Booking>>(`/api/client/bookings/${id}/cancel`)
  return data.data
}
