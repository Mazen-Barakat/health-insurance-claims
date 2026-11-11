import { useCallback, useMemo } from 'react'
import { useSearchParams } from 'react-router-dom'
import type { ClaimListParams, ClaimSort, ClaimStatus, SortDirection } from '@/types/api'
import { CLAIM_STATUSES, PAGE_SIZES } from '@/utils/constants'

const SORTS: ClaimSort[] = ['submitted_at', 'treatment_date', 'amount', 'status', 'member_number']

/** Defaults that are left out of the address bar. */
const DEFAULTS = { sort: 'submitted_at', direction: 'desc', page: 1, per_page: PAGE_SIZES[0] } as const

/**
 * Read a positive whole number from the query string, or fall back.
 */
function positiveInt(value: string | null, fallback: number): number {
  const parsed = Number(value)

  return Number.isInteger(parsed) && parsed > 0 ? parsed : fallback
}

/**
 * Claims list filters stored in the address bar, so a filtered view can be
 * bookmarked, shared, and restored with the browser's back button.
 * Unknown or malformed values fall back to the defaults.
 */
export function useClaimListParams() {
  const [searchParams, setSearchParams] = useSearchParams()

  const params = useMemo<
    Required<Pick<ClaimListParams, 'sort' | 'direction' | 'page' | 'per_page'>> &
      Pick<ClaimListParams, 'member_number' | 'status'>
  >(() => {
    const status = searchParams.get('status')
    const sort = searchParams.get('sort')
    const direction = searchParams.get('direction')
    const perPage = positiveInt(searchParams.get('per_page'), DEFAULTS.per_page)

    return {
      member_number: searchParams.get('member_number')?.trim() || undefined,
      status: CLAIM_STATUSES.includes(status as ClaimStatus) ? (status as ClaimStatus) : undefined,
      sort: SORTS.includes(sort as ClaimSort) ? (sort as ClaimSort) : DEFAULTS.sort,
      direction: direction === 'asc' || direction === 'desc' ? (direction as SortDirection) : DEFAULTS.direction,
      page: positiveInt(searchParams.get('page'), DEFAULTS.page),
      per_page: (PAGE_SIZES as readonly number[]).includes(perPage) ? perPage : DEFAULTS.per_page,
    }
  }, [searchParams])

  /**
   * Change some filters. Any change other than the page itself returns to
   * page 1, because the old page number may no longer exist.
   */
  const update = useCallback(
    (changes: Partial<ClaimListParams>) => {
      setSearchParams(
        (current) => {
          const next = new URLSearchParams(current)

          for (const [key, value] of Object.entries(changes)) {
            const isDefault = value === undefined || value === '' || DEFAULTS[key as keyof typeof DEFAULTS] === value
            if (isDefault) {
              next.delete(key)
            } else {
              next.set(key, String(value))
            }
          }

          if (!('page' in changes)) {
            next.delete('page')
          }

          return next
        },
        { replace: 'member_number' in changes },
      )
    },
    [setSearchParams],
  )

  /** Remove the search and status filter, keeping sort and page size. */
  const clearFilters = useCallback(() => update({ member_number: undefined, status: undefined }), [update])

  return { params, update, clearFilters }
}
