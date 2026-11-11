import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { ArrowUpRight, type LucideIcon } from 'lucide-react'
import { Card } from '@/components/ui/Card'
import { Skeleton } from '@/components/ui/Skeleton'
import { cn } from '@/utils/cn'

/** Colour accent of a statistic. */
export type StatTone = 'brand' | 'amber' | 'emerald' | 'rose'

const TONES: Record<StatTone, { tile: string; bar: string }> = {
  brand: { tile: 'bg-brand-50 text-brand-600', bar: 'from-brand-400 to-brand-600' },
  amber: { tile: 'bg-amber-50 text-amber-600', bar: 'from-amber-300 to-amber-500' },
  emerald: { tile: 'bg-emerald-50 text-emerald-600', bar: 'from-emerald-400 to-emerald-600' },
  rose: { tile: 'bg-rose-50 text-rose-600', bar: 'from-rose-400 to-rose-600' },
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
  const colours = TONES[tone]

  return (
    <Card interactive className="group relative overflow-hidden">
      <div className={cn('absolute inset-x-0 top-0 h-1 bg-gradient-to-r', colours.bar)} aria-hidden="true" />
      <div className="p-6">
        <div className="flex items-start justify-between gap-3">
          <span className={cn('flex h-11 w-11 items-center justify-center rounded-xl', colours.tile)}>
            <Icon className="h-5 w-5" aria-hidden="true" />
          </span>
          <ArrowUpRight
            className="h-4 w-4 text-slate-300 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-brand-600"
            aria-hidden="true"
          />
        </div>
        <p className="mt-5 text-sm font-medium text-slate-500">{label}</p>
        <p className="tabular mt-1 text-2xl font-bold tracking-tight text-slate-900">{value}</p>
        <p className="mt-1.5 text-sm text-slate-500">{detail}</p>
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
    <Card className="p-6">
      <Skeleton className="h-11 w-11 rounded-xl" />
      <Skeleton className="mt-5 h-4 w-28" />
      <Skeleton className="mt-2 h-7 w-36" />
      <Skeleton className="mt-2 h-4 w-40" />
    </Card>
  )
}
