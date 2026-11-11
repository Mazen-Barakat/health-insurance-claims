import { cn } from '@/utils/cn'

export interface SkeletonProps {
  /** Size and shape, e.g. "h-4 w-32" or "h-10 w-10 rounded-full". */
  className?: string
}

/**
 * A shimmering placeholder shown while content loads. Skeletons mirror the
 * shape of the content they stand in for, so the page does not jump when
 * the data arrives.
 */
export function Skeleton({ className }: SkeletonProps) {
  return <div className={cn('skeleton h-4', className)} aria-hidden="true" />
}

export interface SkeletonRowsProps {
  /** Number of rows. */
  rows?: number
  /** Number of columns per row. */
  columns: number
  /** Extra classes per column, e.g. to hide the same columns as the real table. */
  columnClassNames?: (string | undefined)[]
}

/**
 * Placeholder table body rows.
 */
export function SkeletonRows({ rows = 6, columns, columnClassNames = [] }: SkeletonRowsProps) {
  return (
    <>
      {Array.from({ length: rows }, (_, row) => (
        <tr key={row} className="border-b border-slate-100 last:border-0">
          {Array.from({ length: columns }, (_, column) => (
            <td key={column} className={cn('px-4 py-4 first:pl-6', columnClassNames[column])}>
              <Skeleton className={cn(column === 0 ? 'w-24' : 'w-full max-w-[9rem]')} />
            </td>
          ))}
        </tr>
      ))}
    </>
  )
}

/**
 * Wraps skeletons so screen readers announce that content is loading
 * instead of reading out empty placeholders.
 */
export function LoadingRegion({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div role="status" aria-live="polite" aria-busy="true">
      <span className="sr-only">{label}</span>
      {children}
    </div>
  )
}
