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
        'rounded-2xl border border-slate-200/80 bg-white shadow-card',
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
  /** Icon shown in a tinted tile before the heading. */
  icon?: ReactNode
  /** Controls aligned to the right of the heading. */
  action?: ReactNode
  className?: string
}

/**
 * Title row of a card, with an optional icon, description and action.
 */
export function CardHeader({ title, description, icon, action, className }: CardHeaderProps) {
  return (
    <div className={cn('flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5', className)}>
      <div className="flex min-w-0 items-start gap-3">
        {icon && (
          <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
            {icon}
          </span>
        )}
        <div className="min-w-0">
          <h2 className="text-base font-semibold text-slate-900">{title}</h2>
          {description && <p className="mt-0.5 text-sm text-slate-500">{description}</p>}
        </div>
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
