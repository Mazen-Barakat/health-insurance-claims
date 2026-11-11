import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react'
import { StatusBadge } from '@/components/claims/StatusBadge'
import { SkeletonRows } from '@/components/ui/Skeleton'
import { useFormatters } from '@/hooks/useSettings'
import type { Claim, ClaimSort, SortDirection } from '@/types/api'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/format'

interface Column {
  key: string
  label: string
  /** Sort key sent to the API, when the column is sortable. */
  sort?: ClaimSort
  align?: 'right'
  /** Responsive visibility, so the table fits a tablet without scrolling. */
  visibility?: string
}

export interface ClaimsTableProps {
  /** Claims to list. */
  claims: Claim[]
  /** Show skeleton rows instead of data. */
  loading?: boolean
  /** Dim the rows while a new page or filter is loading. */
  refreshing?: boolean
  /** Hide the member column, for tables that belong to one member. */
  hideMember?: boolean
  /** Current sort. Omit, together with `onSortChange`, for a table that cannot be sorted. */
  sort?: ClaimSort
  direction?: SortDirection
  /** Called with the new sort when a column heading is activated. */
  onSortChange?: (sort: ClaimSort, direction: SortDirection) => void
  /** Number of skeleton rows while loading. */
  skeletonRows?: number
  /** Shown in place of the rows when there are no claims. */
  empty?: ReactNode
  /** Accessible description of the table. */
  caption: string
}

/**
 * Claims in a table: reference, member, provider, treatment date, amount,
 * status and submission time. Each row links to the claim's review page.
 * The table never scrolls sideways: the provider (and, below 1280px, the
 * treatment date) are stacked under the claim reference, and the submission
 * time only gets its own column on wide screens. All of it is on the claim page.
 * Sortable columns expose their state to assistive technology.
 */
export function ClaimsTable({
  claims,
  loading = false,
  refreshing = false,
  hideMember = false,
  sort,
  direction,
  onSortChange,
  skeletonRows = 6,
  empty,
  caption,
}: ClaimsTableProps) {
  const { money, dateTime } = useFormatters()

  const columns: Column[] = [
    { key: 'reference', label: 'Claim' },
    ...(hideMember ? [] : [{ key: 'member', label: 'Member', sort: 'member_number' as const }]),
    { key: 'treatment', label: 'Treated', sort: 'treatment_date', visibility: 'hidden xl:table-cell' },
    { key: 'amount', label: 'Amount', sort: 'amount', align: 'right' },
    { key: 'status', label: 'Status', sort: 'status' },
    { key: 'submitted', label: 'Submitted', sort: 'submitted_at', visibility: 'hidden wide:table-cell' },
  ]

  if (!loading && claims.length === 0) {
    return <>{empty}</>
  }

  /** Activate a column: flip the direction if it is already sorted, otherwise sort descending. */
  function toggleSort(column: ClaimSort) {
    onSortChange?.(column, sort === column && direction === 'desc' ? 'asc' : 'desc')
  }

  return (
    <div>
      <table className="w-full text-left text-sm">
        <caption className="sr-only">{caption}</caption>
        <thead>
          <tr className="border-b border-ink-200 bg-ink-50 text-xs font-semibold uppercase tracking-wide text-ink-500">
            {columns.map((column) => {
              const sortable = column.sort !== undefined && onSortChange !== undefined
              const active = sortable && sort === column.sort

              return (
                <th
                  key={column.key}
                  scope="col"
                  aria-sort={active ? (direction === 'asc' ? 'ascending' : 'descending') : undefined}
                  className={cn(
                    'whitespace-nowrap px-3 py-3 first:pl-5 last:pr-5 lg:px-4 lg:first:pl-6 lg:last:pr-6',
                    column.align === 'right' && 'text-right',
                    column.visibility,
                  )}
                >
                  {sortable ? (
                    <button
                      type="button"
                      onClick={() => toggleSort(column.sort!)}
                      className={cn(
                        '-mx-1.5 inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 uppercase tracking-wide transition-colors hover:text-ink-800',
                        active && 'text-brand-700',
                      )}
                    >
                      {column.label}
                      {active ? (
                        direction === 'asc' ? (
                          <ArrowUp className="h-3.5 w-3.5" aria-hidden="true" />
                        ) : (
                          <ArrowDown className="h-3.5 w-3.5" aria-hidden="true" />
                        )
                      ) : (
                        <ChevronsUpDown className="h-3.5 w-3.5 text-ink-300" aria-hidden="true" />
                      )}
                    </button>
                  ) : (
                    column.label
                  )}
                </th>
              )
            })}
          </tr>
        </thead>
        <tbody className={cn('transition-opacity duration-150', refreshing && 'opacity-50')}>
          {loading ? (
            <SkeletonRows
              rows={skeletonRows}
              columns={columns.length}
              columnClassNames={columns.map((column) => column.visibility)}
            />
          ) : (
            claims.map((claim) => (
              <tr
                key={claim.id}
                className="group relative border-b border-ink-100 transition-colors last:border-0 hover:bg-brand-50/40"
              >
                <td className="py-3.5 pl-5 pr-3 lg:pl-6 lg:pr-4">
                  <Link
                    to={`/claims/${claim.id}`}
                    className="whitespace-nowrap rounded-sm font-bold text-brand-700 after:absolute after:inset-0 hover:underline"
                  >
                    {claim.reference}
                  </Link>
                  <p className="mt-0.5 max-w-[15rem] truncate text-xs text-ink-500" title={claim.provider.name}>
                    {claim.provider.name}
                  </p>
                  <p className="tabular text-xs text-ink-500 xl:hidden">Treated {formatDate(claim.treatment_date)}</p>
                </td>
                {!hideMember && (
                  <td className="px-3 py-3.5 lg:px-4">
                    <p className="font-semibold text-ink-900">{claim.member.full_name}</p>
                    <p className="text-xs text-ink-500">{claim.member.member_number}</p>
                  </td>
                )}
                <td className="tabular hidden whitespace-nowrap px-4 py-3.5 text-ink-700 xl:table-cell">
                  {formatDate(claim.treatment_date)}
                </td>
                <td className="tabular whitespace-nowrap px-3 py-3.5 text-right font-bold text-ink-900 lg:px-4">
                  {money(claim.amount)}
                </td>
                <td className="whitespace-nowrap px-3 py-3.5 pr-5 lg:px-4 wide:pr-4">
                  <StatusBadge status={claim.status} />
                </td>
                <td className="tabular hidden whitespace-nowrap py-3.5 pl-4 pr-6 text-ink-500 wide:table-cell">
                  {dateTime(claim.submitted_at)}
                </td>
              </tr>
            ))
          )}
        </tbody>
      </table>
    </div>
  )
}
