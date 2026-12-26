export type UserRole = 'admin' | 'client'
export type BookingType = 'individual' | 'group'
export type BookingStatus = 'confirmed' | 'cancelled'
export type AuthIntent = 'login' | 'register_admin' | 'booking'

export interface User {
  id: number
  first_name: string
  last_name: string
  full_name: string
  phone: string
  business_name: string | null
  role: UserRole
  phone_verified_at: string | null
}

export interface Schedule {
  id: number
  public_slug: string
  public_url: string
  booking_type: BookingType
  max_participants: number
  start_time: string
  end_time: string
  timezone: string
  is_active: boolean
  working_days: number[]
  admin?: {
    id: number
    first_name: string
    last_name: string
    full_name: string
    business_name: string | null
  }
}

export interface Slot {
  date: string
  start_time: string
  end_time: string
  capacity: number
  booked: number
  remaining: number
  available: boolean
}

export interface AvailabilityDay {
  date: string
  slots: Slot[]
}

export interface Booking {
  id: number
  booking_date: string
  start_time: string
  end_time: string
  status: BookingStatus
  admin?: {
    id: number
    full_name: string
    business_name: string | null
  }
  client?: {
    id: number
    full_name: string
    first_name: string
    last_name: string
    phone: string
  }
  schedule?: {
    id: number
    public_slug: string
    booking_type: BookingType
    timezone?: string
  }
  created_at: string
}

export interface DashboardData {
  bookings_count: number
  free_seats: number
  upcoming_bookings: Booking[]
  schedule: Schedule | null
  public_url: string | null
}

export interface PublicProfile {
  business_name: string | null
  admin_name: string
  booking_type: BookingType
  max_participants: number
  timezone: string
  public_slug: string
}

export interface ApiResponse<T> {
  success: boolean
  message: string
  data: T
  errors?: Record<string, string[]>
}

export interface SchedulePayload {
  working_days: number[]
  start_time: string
  end_time: string
  booking_type: BookingType
  max_participants?: number
  timezone?: string
  is_active?: boolean
}
