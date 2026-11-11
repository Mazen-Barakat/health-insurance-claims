import { http } from '@/api/client'
import type { DashboardStats, Settings } from '@/types/api'

/**
 * Fetch the headline figures for the dashboard.
 */
export async function fetchDashboardStats(): Promise<DashboardStats> {
  const { data } = await http.get<{ data: DashboardStats }>('/dashboard/stats')

  return data.data
}

/**
 * Fetch business settings: currency, timezone and today's business date.
 */
export async function fetchSettings(): Promise<Settings> {
  const { data } = await http.get<{ data: Settings }>('/settings')

  return data.data
}
