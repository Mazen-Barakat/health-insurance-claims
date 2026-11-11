import { useQuery } from '@tanstack/react-query'
import { fetchPossibleDuplicates } from '@/api/claims'
import { queryKeys } from '@/api/queryKeys'
import { useDebouncedValue } from '@/hooks/useDebouncedValue'
import type { SubmitClaimPayload } from '@/types/api'

/**
 * Existing claims that look like the one being entered. Checks only once the
 * form holds a complete, valid claim (pass null until then), and waits for
 * typing to pause so the server is not asked on every keystroke.
 */
export function usePossibleDuplicates(payload: SubmitClaimPayload | null) {
  const debounced = useDebouncedValue(payload, 400)

  return useQuery({
    queryKey: queryKeys.claims.duplicates(
      debounced ?? { member_id: 0, provider_name: '', treatment_date: '', amount: '' },
    ),
    queryFn: () => fetchPossibleDuplicates(debounced!),
    enabled: debounced !== null,
    staleTime: 10_000,
  })
}
