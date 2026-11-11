import type { ReactNode } from 'react'
import { cn } from '@/utils/cn'

export interface InfoItemProps {
  /** What the value is, in sentence case. */
  label: string
  /** The value itself. */
  children: ReactNode
  /** Optional small print under the value. */
  hint?: ReactNode
  className?: string
}

/**
 * One labelled fact inside a description list (`<dl>`), such as
 * "Treatment date: 24 Sept 2026". Used by every details panel so labels and
 * values look the same everywhere.
 */
export function InfoItem({ label, children, hint, className }: InfoItemProps) {
  return (
    <div className={cn('min-w-0', className)}>
      <dt className="text-sm text-ink-500">{label}</dt>
      <dd className="mt-0.5 font-semibold text-ink-900">{children}</dd>
      {hint && <dd className="mt-0.5 text-xs text-ink-500">{hint}</dd>}
    </div>
  )
}
