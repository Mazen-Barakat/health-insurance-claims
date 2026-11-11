import { cn } from '@/utils/cn'

/** Colour of the filled part of a progress bar. */
export type ProgressTone = 'brand' | 'success' | 'warning' | 'danger'

const TONE_CLASSES: Record<ProgressTone, string> = {
  brand: 'bg-brand-500',
  success: 'bg-success-500',
  warning: 'bg-warning-500',
  danger: 'bg-danger-500',
}

export interface ProgressBarProps {
  /** Filled share, from 0 to 100. Values outside the range are clamped. */
  value: number
  /** What the bar measures, for screen readers. */
  label: string
  /** Human-readable value, e.g. "EGP 6,000.00 of EGP 10,000.00 used". */
  valueText?: string
  /** Colour of the fill. Defaults to "brand". */
  tone?: ProgressTone
  /** Thickness. Defaults to "md". */
  size?: 'sm' | 'md'
  className?: string
}

/**
 * A horizontal bar showing how much of a total has been used.
 */
export function ProgressBar({ value, label, valueText, tone = 'brand', size = 'md', className }: ProgressBarProps) {
  const clamped = Math.min(100, Math.max(0, value))

  return (
    <div
      role="progressbar"
      aria-label={label}
      aria-valuemin={0}
      aria-valuemax={100}
      aria-valuenow={Math.round(clamped)}
      aria-valuetext={valueText}
      className={cn('w-full overflow-hidden rounded-full bg-ink-100', size === 'sm' ? 'h-1.5' : 'h-2.5', className)}
    >
      <div
        className={cn('h-full rounded-full transition-[width] duration-500 ease-out', TONE_CLASSES[tone])}
        // A sliver stays visible for any non-zero value so small usage is not mistaken for none.
        style={{ width: `${clamped > 0 ? Math.max(clamped, 1.5) : 0}%` }}
      />
    </div>
  )
}
