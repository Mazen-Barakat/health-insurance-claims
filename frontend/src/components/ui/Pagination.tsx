import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import type { PaginationMeta } from '@/types/api'
import { formatCount } from '@/utils/format'

export interface PaginationProps {
  /** Pagination metadata from the API. */
  meta: PaginationMeta
  /** Called with the page to show. */
  onPageChange: (page: number) => void
  /** What is being paged, in the plural, e.g. "claims". */
  itemLabel: string
  /** Disables the controls while a page is loading. */
  disabled?: boolean
}

/**
 * Previous/next controls with a summary of which items are shown.
 */
export function Pagination({ meta, onPageChange, itemLabel, disabled = false }: PaginationProps) {
  const { current_page: page, last_page: lastPage, total, from, to } = meta

  return (
    <nav
      aria-label={`${itemLabel} pagination`}
      className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row"
    >
      <p className="text-sm text-slate-500" aria-live="polite">
        {total === 0 ? (
          `No ${itemLabel}`
        ) : (
          <>
            Showing <span className="font-semibold text-slate-700">{formatCount(from ?? 0)}</span> to{' '}
            <span className="font-semibold text-slate-700">{formatCount(to ?? 0)}</span> of{' '}
            <span className="font-semibold text-slate-700">{formatCount(total)}</span> {itemLabel}
          </>
        )}
      </p>
      <div className="flex items-center gap-2">
        <Button
          variant="secondary"
          size="sm"
          icon={<ChevronLeft className="h-4 w-4" aria-hidden="true" />}
          disabled={disabled || page <= 1}
          onClick={() => onPageChange(page - 1)}
        >
          Previous
        </Button>
        <span className="tabular px-2 text-sm text-slate-600">
          Page {formatCount(page)} of {formatCount(Math.max(lastPage, 1))}
        </span>
        <Button
          variant="secondary"
          size="sm"
          disabled={disabled || page >= lastPage}
          onClick={() => onPageChange(page + 1)}
        >
          Next
          <ChevronRight className="h-4 w-4" aria-hidden="true" />
        </Button>
      </div>
    </nav>
  )
}
