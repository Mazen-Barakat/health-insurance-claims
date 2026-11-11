import type { HTMLAttributes, ReactNode } from 'react'
import { cn } from '@/utils/cn'

export interface CardProps extends HTMLAttributes<HTMLDivElement> {
  /** Lift the card on hover, for cards that are links. */
  interactive?: boolean
}

/**
 * A raised surface that groups related content.
 */
export function Card({ interactive = false, className, ...props }: CardProps) {
  return (
    <div
      className={cn(
        'rounded-2xl border border-ink-200 bg-surface shadow-card',
        interactive && 'transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-raised',
        className,
      )}
      {...props}
    />
  )
}

export interface CardHeaderProps {
  /** Heading of the card. */
  title: ReactNode
  /** Supporting text under the heading. */
  description?: ReactNode
  /** Controls aligned to the right of the heading. */
  action?: ReactNode
  className?: string
}

/**
 * Title row of a card, with an optional description and action. Titles are
 * plain text on purpose: a decorative icon on every card adds noise, not meaning.
 */
export function CardHeader({ title, description, action, className }: CardHeaderProps) {
  return (
    <div className={cn('flex items-start justify-between gap-4 border-b border-ink-100 px-6 py-4', className)}>
      <div className="min-w-0">
        <h2 className="text-base font-bold text-ink-900">{title}</h2>
        {description && <p className="mt-0.5 text-sm text-ink-500">{description}</p>}
      </div>
      {action && <div className="shrink-0">{action}</div>}
    </div>
  )
}

/**
 * Padded content area of a card.
 */
export function CardBody({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
  return <div className={cn('px-6 py-5', className)} {...props} />
}
