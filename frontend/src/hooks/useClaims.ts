import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { fetchClaim, fetchClaims, fetchProviders } from '@/api/claims'
import { queryKeys } from '@/api/queryKeys'
import type { ClaimListParams } from '@/types/api'

/**
 * One page of claims matching the filters. The previous page stays visible
 * while the next one loads, so the table does not flash empty.
 */
export function useClaims(params: ClaimListParams, options: { enabled?: boolean } = {}) {
  return useQuery({
    queryKey: queryKeys.claims.list(params),
    queryFn: () => fetchClaims(params),
    placeholderData: keepPreviousData,
    enabled: options.enabled ?? true,
  })
}

/**
 * One claim with the decisions currently available to a reviewer.
 */
export function useClaim(claimId: number) {
  return useQuery({
    queryKey: queryKeys.claims.detail(claimId),
    queryFn: () => fetchClaim(claimId),
    enabled: Number.isInteger(claimId) && claimId > 0,
  })
}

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
