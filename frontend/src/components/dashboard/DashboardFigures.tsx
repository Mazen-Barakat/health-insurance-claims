import { CheckCircle2, Clock, Users, XCircle } from 'lucide-react'
import { StatCard, StatCardSkeleton } from '@/components/dashboard/StatCard'
import { LoadingRegion } from '@/components/ui/Skeleton'
import { useFormatters } from '@/hooks/useSettings'
import type { DashboardStats } from '@/types/api'
import { formatCount, pluralise } from '@/utils/format'

/**
 * The four headline figures. Each card opens the list behind its number.
 */
export function DashboardFigures({ stats }: { stats: DashboardStats | undefined }) {
  const { money } = useFormatters()

  if (!stats) {
    return (
      <LoadingRegion label="Loading figures">
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          {Array.from({ length: 4 }, (_, index) => (
            <StatCardSkeleton key={index} />
          ))}
        </div>
      </LoadingRegion>
    )
  }

  return (
    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard
        label="Waiting for review"
        value={formatCount(stats.claims.pending.count)}
        detail={`${money(stats.claims.pending.amount)} requested`}
        icon={Clock}
        tone="warning"
        to="/claims?status=pending&sort=submitted_at&direction=asc"
        linkLabel="See claims waiting for review"
      />
      <StatCard
        label="Approved"
        value={money(stats.claims.approved.amount)}
        detail={`Paid back on ${pluralise(stats.claims.approved.count, 'claim')}`}
        icon={CheckCircle2}
        tone="success"
        to="/claims?status=approved"
        linkLabel="See approved claims"
      />
      <StatCard
        label="Rejected"
        value={formatCount(stats.claims.rejected.count)}
        detail={`${money(stats.claims.rejected.amount)} not paid`}
        icon={XCircle}
        tone="danger"
        to="/claims?status=rejected"
        linkLabel="See rejected claims"
      />
      <StatCard
        label="Members"
        value={formatCount(stats.members.total)}
        detail={`${formatCount(stats.members.with_active_coverage)} covered today`}
        icon={Users}
        tone="brand"
        to="/members"
        linkLabel="See all members"
      />
    </div>
  )
}
