import { Link } from 'react-router-dom'
import { ArrowRight, CircleCheckBig } from 'lucide-react'
import { ClaimsTable } from '@/components/claims/ClaimsTable'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import type { Claim } from '@/types/api'

/** Link to the full list of pending claims, oldest first. */
const ALL_PENDING = '/claims?status=pending&sort=submitted_at&direction=asc'

export interface PendingClaimsCardProps {
  /** The oldest pending claims. */
  claims: Claim[]
  /** Total number of pending claims. */
  total: number
  loading: boolean
  error: unknown
  onRetry: () => void
}

/**
 * The claims that need a decision, oldest first, so the dashboard points at
 * the next piece of work rather than at history.
 */
export function PendingClaimsCard({ claims, total, loading, error, onRetry }: PendingClaimsCardProps) {
  return (
    <Card>
      <CardHeader
        title="Waiting for review"
        description="Oldest first, so nothing waits too long."
        action={
          total > claims.length && (
            <Link to={ALL_PENDING} className={buttonClasses('secondary', 'sm')}>
              See all {total}
              <ArrowRight className="h-4 w-4" aria-hidden="true" />
            </Link>
          )
        }
      />
      {error ? (
        <ErrorState error={error} subject="pending claims" onRetry={onRetry} />
      ) : (
        <ClaimsTable
          caption="Pending claims, oldest first"
          claims={claims}
          loading={loading}
          skeletonRows={5}
          empty={
            <EmptyState
              icon={<CircleCheckBig className="h-6 w-6" aria-hidden="true" />}
              title="Nothing to review"
              description="Every claim has a decision. New claims will appear here as soon as they are submitted."
            />
          }
        />
      )}
    </Card>
  )
}
