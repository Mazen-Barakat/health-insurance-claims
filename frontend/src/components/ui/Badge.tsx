import type { ReactNode } from 'react'
import { cn } from '@/utils/cn'

/** Colour meaning of a badge. */
export type BadgeTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger'

const TONE_CLASSES: Record<BadgeTone, string> = {
  neutral: 'bg-ink-100 text-ink-700 ring-ink-200',
  info: 'bg-brand-50 text-brand-700 ring-brand-200',
  success: 'bg-success-50 text-success-700 ring-success-200',
  warning: 'bg-warning-50 text-warning-800 ring-warning-200',
  danger: 'bg-danger-50 text-danger-700 ring-danger-200',
}

const DOT_CLASSES: Record<BadgeTone, string> = {
  neutral: 'bg-ink-400',
  info: 'bg-brand-500',
  success: 'bg-success-500',
  warning: 'bg-warning-500',
  danger: 'bg-danger-500',
}

export interface BadgeProps {
  /** Colour meaning. Defaults to "neutral". */
  tone?: BadgeTone
  /** Show a coloured dot before the label. */
  dot?: boolean
  /** Icon shown before the label, instead of the dot. */
  icon?: ReactNode
  className?: string
  children: ReactNode
}

/**
 * A small pill for statuses and short labels. Meaning is never carried by
 * colour alone: the label text always states it.
 */
export function Badge({ tone = 'neutral', dot = false, icon, className, children }: BadgeProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset',
        TONE_CLASSES[tone],
        className,
      )}
    >
      {icon ?? (dot && <span className={cn('h-1.5 w-1.5 rounded-full', DOT_CLASSES[tone])} aria-hidden="true" />)}
      {children}
    </span>
  )
}
