import { DashboardFigures } from '@/components/dashboard/DashboardFigures'
import { DashboardWelcome } from '@/components/dashboard/DashboardWelcome'
import { PendingClaimsCard } from '@/components/dashboard/PendingClaimsCard'
import { Card } from '@/components/ui/Card'
import { ErrorState } from '@/components/ui/ErrorState'
import { useClaims } from '@/hooks/useClaims'
import { useDashboardStats } from '@/hooks/useDashboard'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

/** Number of waiting claims listed on the dashboard. */
const PENDING_PREVIEW = 5

/**
 * Dashboard: a greeting with today's workload, the headline figures, and
 * the claims waiting for a decision, oldest first.
 */
export function DashboardPage() {
  useDocumentTitle('Dashboard')

  const stats = useDashboardStats()
  const pending = useClaims({ status: 'pending', sort: 'submitted_at', direction: 'asc', per_page: PENDING_PREVIEW })

  return (
    <div className="space-y-6">
      <DashboardWelcome
        pendingCount={pending.data?.meta.total}
        oldestPendingSince={pending.data?.data[0]?.submitted_at}
      />

      <section aria-label="Figures">
        {stats.isError ? (
          <Card>
            <ErrorState error={stats.error} subject="the figures" onRetry={() => void stats.refetch()} />
          </Card>
        ) : (
          <DashboardFigures stats={stats.data} />
        )}
      </section>

      <PendingClaimsCard
        claims={pending.data?.data ?? []}
        total={pending.data?.meta.total ?? 0}
        loading={pending.isPending}
        error={pending.isError ? pending.error : null}
        onRetry={() => void pending.refetch()}
      />
    </div>
  )
}
