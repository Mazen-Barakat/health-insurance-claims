import { useMutation, useQueryClient } from '@tanstack/react-query'
import { approveClaim, rejectClaim, submitClaim } from '@/api/claims'
import { queryKeys } from '@/api/queryKeys'
import type { SubmitClaimPayload } from '@/types/api'

/**
 * Refresh everything a claim change can affect: claim lists and details,
 * member benefit figures, the dashboard and the provider suggestions.
 */
function useInvalidateClaimData() {
  const queryClient = useQueryClient()

  return () =>
    Promise.all([
      queryClient.invalidateQueries({ queryKey: queryKeys.claims.all }),
      queryClient.invalidateQueries({ queryKey: queryKeys.members.all }),
      queryClient.invalidateQueries({ queryKey: queryKeys.dashboard }),
      queryClient.invalidateQueries({ queryKey: queryKeys.providers }),
    ])
}

/**
 * Submit a new claim.
 */
export function useSubmitClaim() {
  const invalidate = useInvalidateClaimData()

  return useMutation({
    mutationFn: (payload: SubmitClaimPayload) => submitClaim(payload),
    onSuccess: invalidate,
  })
}

/**
 * Approve a pending claim. Data is refreshed whether or not the approval
 * succeeds: a refusal often means another reviewer changed the figures.
 */
export function useApproveClaim(claimId: number) {
  const invalidate = useInvalidateClaimData()

  return useMutation({
    mutationFn: () => approveClaim(claimId),
    onSettled: invalidate,
  })
}

/**
 * Reject a pending claim with a reason.
 */
export function useRejectClaim(claimId: number) {
  const invalidate = useInvalidateClaimData()

  return useMutation({
    mutationFn: (reason: string) => rejectClaim(claimId, reason),
    onSettled: invalidate,
  })
}
