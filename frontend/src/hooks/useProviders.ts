import { useQuery } from '@tanstack/react-query'
import { fetchProviders } from '@/api/claims'
import { queryKeys } from '@/api/queryKeys'

/**
 * Healthcare providers already known to the system, for suggestions.
 */
export function useProviders() {
  return useQuery({
    queryKey: queryKeys.providers,
    queryFn: fetchProviders,
    staleTime: 60_000,
  })
}
