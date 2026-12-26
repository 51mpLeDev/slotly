import type { ApiResponse, Booking, DashboardData, Schedule, SchedulePayload } from '../types'
import { api, ensureCsrf } from './client'

export async function fetchDashboard(): Promise<DashboardData> {
  const { data } = await api.get<ApiResponse<DashboardData>>('/api/admin/dashboard')
  return data.data
}

export async function fetchSchedule(): Promise<Schedule | null> {
  const { data } = await api.get<ApiResponse<Schedule | null>>('/api/admin/schedule')
  return data.data
}

export async function saveSchedule(payload: SchedulePayload, exists: boolean): Promise<Schedule> {
  await ensureCsrf()
  const request = exists
    ? api.put<ApiResponse<Schedule>>('/api/admin/schedule', payload)
    : api.post<ApiResponse<Schedule>>('/api/admin/schedule', payload)
  const { data } = await request
  return data.data
}

export async function fetchAdminBookings(): Promise<Booking[]> {
  const { data } = await api.get<ApiResponse<Booking[]>>('/api/admin/bookings')
  return data.data
}
