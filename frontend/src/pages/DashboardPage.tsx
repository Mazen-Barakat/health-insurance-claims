import { useState } from 'react'
import { Link } from 'react-router-dom'
import {
  ArrowRight,
  CheckCircle2,
  Clock,
  FilePlus2,
  FileText,
  Inbox,
  Search,
  Users,
  XCircle,
  type LucideIcon,
} from 'lucide-react'
import { ClaimsTable } from '@/components/claims/ClaimsTable'
import { StatCard, StatCardSkeleton } from '@/components/dashboard/StatCard'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { LoadingRegion } from '@/components/ui/Skeleton'
import { useDashboardStats } from '@/hooks/useDashboard'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useFormatters, useSettings } from '@/hooks/useSettings'
import { IMAGES } from '@/utils/constants'
import { formatCount, formatDate, pluralise } from '@/utils/format'

/**
 * Dashboard: what needs attention today, headline figures, shortcuts to the
 * common tasks, and the most recently submitted claims.
 */
export function DashboardPage() {
  useDocumentTitle('Dashboard')

  const { money } = useFormatters()
  const { data: settings } = useSettings()
  const { data: stats, isPending, isError, error, refetch } = useDashboardStats()

  return (
    <>
      <Hero pendingCount={stats?.claims.pending.count} today={settings?.today} />

      {isError ? (
        <Card className="mt-8">
          <ErrorState error={error} subject="the dashboard" onRetry={() => void refetch()} />
        </Card>
      ) : (
        <>
          <section aria-labelledby="overview-heading" className="mt-8">
            <h2 id="overview-heading" className="sr-only">
              Overview
            </h2>
            {isPending ? (
              <LoadingRegion label="Loading figures">
                <div className="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
                  {Array.from({ length: 4 }, (_, index) => (
                    <StatCardSkeleton key={index} />
                  ))}
                </div>
              </LoadingRegion>
            ) : (
              <div className="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                  label="Members"
                  value={formatCount(stats.members.total)}
                  detail={`${formatCount(stats.members.with_active_coverage)} with active coverage`}
                  icon={Users}
                  tone="brand"
                  to="/members"
                  linkLabel="View all members"
                />
                <StatCard
                  label="Awaiting review"
                  value={formatCount(stats.claims.pending.count)}
                  detail={`${money(stats.claims.pending.amount)} requested`}
                  icon={Clock}
                  tone="warning"
                  to="/claims?status=pending"
                  linkLabel="View pending claims"
                />
                <StatCard
                  label="Total approved"
                  value={money(stats.claims.approved.amount)}
                  detail={`Across ${pluralise(stats.claims.approved.count, 'approved claim')}`}
                  icon={CheckCircle2}
                  tone="success"
                  to="/claims?status=approved"
                  linkLabel="View approved claims"
                />
                <StatCard
                  label="Rejected"
                  value={formatCount(stats.claims.rejected.count)}
                  detail={`${money(stats.claims.rejected.amount)} not reimbursed`}
                  icon={XCircle}
                  tone="danger"
                  to="/claims?status=rejected"
                  linkLabel="View rejected claims"
                />
              </div>
            )}
          </section>

          <section aria-labelledby="quick-actions-heading" className="mt-8">
            <h2 id="quick-actions-heading" className="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-500">
              Quick actions
            </h2>
            <div className="grid gap-4 md:grid-cols-3">
              <QuickAction
                to="/claims/new"
                icon={FilePlus2}
                title="Submit a claim"
                description="Record a reimbursement request for a member."
              />
              <QuickAction
                to="/claims?status=pending&sort=submitted_at&direction=asc"
                icon={Clock}
                title="Review pending claims"
                description="Oldest first, so nothing waits too long."
              />
              <QuickAction
                to="/members"
                icon={Search}
                title="Check a member's coverage"
                description="Coverage dates, limit and remaining benefit."
              />
            </div>
          </section>

          <Card className="mt-8">
            <CardHeader
              icon={<FileText className="h-5 w-5" aria-hidden="true" />}
              title="Recent claims"
              description="The latest submissions across all members."
              action={
                <Link to="/claims" className={buttonClasses('secondary', 'sm')}>
                  View all
                  <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </Link>
              }
            />
            <ClaimsTable
              caption="Most recently submitted claims"
              claims={stats?.recent_claims ?? []}
              loading={isPending}
              skeletonRows={5}
              empty={
                <EmptyState
                  icon={<Inbox className="h-5 w-5" aria-hidden="true" />}
                  imageUrl={IMAGES.desk}
                  title="No claims yet"
                  description="Claims appear here as soon as they are submitted."
                  action={
                    <Link to="/claims/new" className={buttonClasses('primary')}>
                      Submit a claim
                    </Link>
                  }
                />
              }
            />
          </Card>
        </>
      )}
    </>
  )
}

/**
 * Welcome banner with a photograph and the day's priority.
 */
function Hero({ pendingCount, today }: { pendingCount: number | undefined; today: string | undefined }) {
  const [imageFailed, setImageFailed] = useState(false)

  return (
    <section className="relative overflow-hidden rounded-3xl bg-brand-900 shadow-raised">
      {!imageFailed && (
        <img
          src={IMAGES.hero}
          alt=""
          onError={() => setImageFailed(true)}
          className="absolute inset-0 h-full w-full object-cover object-center opacity-60"
        />
      )}
      <div
        className="absolute inset-0 bg-gradient-to-r from-brand-950 via-brand-950/85 to-brand-900/30"
        aria-hidden="true"
      />
      <div className="relative px-6 py-10 sm:px-10 sm:py-12">
        <p className="text-sm font-medium text-brand-200">{today ? formatDate(today) : ' '}</p>
        <h1 className="mt-2 max-w-xl text-2xl font-bold tracking-tight text-white sm:text-3xl">
          Claims operations dashboard
        </h1>
        <p className="mt-3 max-w-xl text-sm text-brand-100/90 sm:text-base">
          {pendingCount === undefined
            ? 'Loading today’s workload…'
            : pendingCount === 0
              ? 'Every claim has been reviewed. New submissions will appear here.'
              : `${pluralise(pendingCount, 'claim is', 'claims are')} waiting for a decision.`}
        </p>
        <div className="mt-6 flex flex-wrap gap-3">
          <Link
            to="/claims?status=pending&sort=submitted_at&direction=asc"
            className={buttonClasses(
              'primary',
              'lg',
              'bg-surface text-brand-800 hover:bg-brand-50 active:bg-brand-100',
            )}
          >
            <Clock className="h-5 w-5" aria-hidden="true" />
            Review pending claims
          </Link>
          <Link
            to="/claims/new"
            className={buttonClasses(
              'ghost',
              'lg',
              'text-white ring-1 ring-inset ring-white/30 hover:bg-white/10 hover:text-white',
            )}
          >
            <FilePlus2 className="h-5 w-5" aria-hidden="true" />
            Submit a claim
          </Link>
        </div>
      </div>
    </section>
  )
}

/**
 * A shortcut to a common task.
 */
function QuickAction({
  to,
  icon: Icon,
  title,
  description,
}: {
  to: string
  icon: LucideIcon
  title: string
  description: string
}) {
  return (
    <Link
      to={to}
      className="group flex items-center gap-4 rounded-2xl border border-ink-200/80 bg-surface p-4 shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-raised"
    >
      <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition-colors group-hover:bg-brand-600 group-hover:text-white">
        <Icon className="h-5 w-5" aria-hidden="true" />
      </span>
      <span className="min-w-0 flex-1">
        <span className="block text-sm font-semibold text-ink-900">{title}</span>
        <span className="block text-sm text-ink-500">{description}</span>
      </span>
      <ArrowRight
        className="h-4 w-4 shrink-0 text-ink-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600"
        aria-hidden="true"
      />
    </Link>
  )
}
