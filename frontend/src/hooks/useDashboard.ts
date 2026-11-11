import { useQuery } from '@tanstack/react-query'
import { fetchDashboardStats } from '@/api/dashboard'
import { queryKeys } from '@/api/queryKeys'

/**
 * Headline figures for the dashboard. Refreshed every minute so a dashboard
 * left open reflects decisions made by other reviewers.
 */
export function useDashboardStats() {
  return useQuery({
    queryKey: queryKeys.dashboard,
    queryFn: fetchDashboardStats,
    refetchInterval: 60_000,
  })
}
