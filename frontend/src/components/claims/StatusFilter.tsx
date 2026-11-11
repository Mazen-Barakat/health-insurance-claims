import type { ClaimStatus } from '@/types/api'
import { cn } from '@/utils/cn'
import { CLAIM_STATUSES, STATUS_LABELS } from '@/utils/constants'

const DOTS: Record<ClaimStatus, string> = {
  pending: 'bg-amber-500',
  approved: 'bg-emerald-500',
  rejected: 'bg-rose-500',
}

export interface StatusFilterProps {
  /** Selected status, or undefined for all statuses. */
  value: ClaimStatus | undefined
  /** Called with the new selection. */
  onChange: (status: ClaimStatus | undefined) => void
}

/**
 * Segmented control for filtering claims by status. Built from radio
 * buttons, so it is operable with the arrow keys and announced as a group.
 */
export function StatusFilter({ value, onChange }: StatusFilterProps) {
  const options: { value: ClaimStatus | undefined; label: string }[] = [
    { value: undefined, label: 'All' },
    ...CLAIM_STATUSES.map((status) => ({ value: status, label: STATUS_LABELS[status] })),
  ]

  return (
    <fieldset>
      <legend className="sr-only">Filter by status</legend>
      <div className="inline-flex flex-wrap gap-1 rounded-xl bg-surface-sunken p-1">
        {options.map((option) => {
          const selected = option.value === value

          return (
            <label
              key={option.label}
              className={cn(
                'relative flex cursor-pointer items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-all duration-150',
                'has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500',
                selected ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800',
              )}
            >
              <input
                type="radio"
                name="status-filter"
                className="sr-only"
                checked={selected}
                onChange={() => onChange(option.value)}
              />
              {option.value && <span className={cn('h-2 w-2 rounded-full', DOTS[option.value])} aria-hidden="true" />}
              {option.label}
            </label>
          )
        })}
      </div>
    </fieldset>
  )
}
