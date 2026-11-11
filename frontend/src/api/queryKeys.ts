import type { ClaimListParams, SubmitClaimPayload } from '@/types/api'

/**
 * Central definition of TanStack Query cache keys.
 *
 * Keys are hierarchical, so invalidating `queryKeys.claims.all` refreshes
 * every claims list and detail at once after a decision is made.
 */
export const queryKeys = {
  settings: ['settings'] as const,
  dashboard: ['dashboard'] as const,
  providers: ['providers'] as const,
  members: {
    all: ['members'] as const,
    list: (search: string) => ['members', 'list', search] as const,
    detail: (memberId: number) => ['members', 'detail', memberId] as const,
  },
  claims: {
    all: ['claims'] as const,
    list: (params: ClaimListParams) => ['claims', 'list', params] as const,
    detail: (claimId: number) => ['claims', 'detail', claimId] as const,
    duplicates: (payload: SubmitClaimPayload) => ['claims', 'duplicates', payload] as const,
  },
}
