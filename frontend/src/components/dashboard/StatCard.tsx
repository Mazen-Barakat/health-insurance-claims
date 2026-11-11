import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { ArrowUpRight, type LucideIcon } from 'lucide-react'
import { Card } from '@/components/ui/Card'
import { Skeleton } from '@/components/ui/Skeleton'
import { cn } from '@/utils/cn'

/** Colour accent of a statistic. */
export type StatTone = 'brand' | 'warning' | 'success' | 'danger'

/** Icon tile colours. The figure itself always stays in neutral ink. */
const TONES: Record<StatTone, string> = {
  brand: 'bg-brand-50 text-brand-600',
  warning: 'bg-warning-50 text-warning-600',
  success: 'bg-success-50 text-success-600',
  danger: 'bg-danger-50 text-danger-600',
}

export interface StatCardProps {
  /** What the figure measures. */
  label: string
  /** The headline figure. */
  value: ReactNode
  /** Context under the figure. */
  detail: ReactNode
  icon: LucideIcon
  tone: StatTone
  /** Page that lists the items behind the figure. */
  to: string
  /** Accessible name of the link, e.g. "View pending claims". */
  linkLabel: string
}

/**
 * One headline figure on the dashboard. The card links to the list it
 * summarises, so every number is one click away from its detail.
 */
export function StatCard({ label, value, detail, icon: Icon, tone, to, linkLabel }: StatCardProps) {
  return (
    <Card interactive className="group relative">
      <div className="p-5">
        <div className="flex items-center gap-3">
          <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', TONES[tone])}>
            <Icon className="h-[1.125rem] w-[1.125rem]" aria-hidden="true" />
          </span>
          <p className="min-w-0 flex-1 text-sm font-semibold text-ink-600">{label}</p>
          <ArrowUpRight
            className="h-4 w-4 shrink-0 text-ink-300 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-brand-600"
            aria-hidden="true"
          />
        </div>
        <p className="tabular mt-4 text-[1.75rem] font-bold leading-none tracking-tight text-ink-900">{value}</p>
        <p className="mt-2 text-sm text-ink-500">{detail}</p>
        <Link to={to} className="absolute inset-0 rounded-2xl" aria-label={linkLabel} />
      </div>
    </Card>
  )
}

/**
 * Placeholder with the shape of a statistic card.
 */
export function StatCardSkeleton() {
  return (
    <Card className="p-5">
      <div className="flex items-center gap-3">
        <Skeleton className="h-9 w-9 rounded-lg" />
        <Skeleton className="h-4 w-28" />
      </div>
      <Skeleton className="mt-4 h-7 w-36" />
      <Skeleton className="mt-2 h-4 w-40" />
    </Card>
  )
}
