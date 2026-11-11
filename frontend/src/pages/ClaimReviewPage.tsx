import { Link, useParams } from 'react-router-dom'
import { FileQuestion } from 'lucide-react'
import { isApiError } from '@/api/client'
import { ClaimDecisionPanel } from '@/components/claims/ClaimDecisionPanel'
import { ClaimReviewSkeleton } from '@/components/claims/ClaimReviewSkeleton'
import { ClaimSummaryCard } from '@/components/claims/ClaimSummaryCard'
import { ClaimTimeline } from '@/components/claims/ClaimTimeline'
import { StatusBadge } from '@/components/claims/StatusBadge'
import { PageHeader } from '@/components/layout/PageHeader'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { useClaim } from '@/hooks/useClaims'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

/**
 * Claim page: what was claimed and its history on the left, the decision on
 * the right.
 *
 * Approval is offered only when the policy's remaining benefit covers the
 * amount; otherwise the page says why and offers rejection. The server
 * re-checks every decision, so a refusal caused by another reviewer acting
 * at the same time is explained rather than hidden.
 */
export function ClaimReviewPage() {
  const claimId = Number(useParams().claimId)
  const { data: claim, isPending, isError, error, refetch } = useClaim(claimId)

  useDocumentTitle(claim ? `Claim ${claim.reference}` : 'Claim')

  const back = { to: '/claims', label: 'All claims' }

  if (!Number.isInteger(claimId) || claimId <= 0 || (isApiError(error) && error.status === 404)) {
    return (
      <>
        <PageHeader title="Claim not found" back={back} />
        <Card>
          <EmptyState
            icon={<FileQuestion className="h-6 w-6" aria-hidden="true" />}
            title="We couldn't find this claim"
            description="The link may be out of date. Try searching the claims list by member number."
            action={
              <Link to="/claims" className={buttonClasses('primary')}>
                Go to claims
              </Link>
            }
          />
        </Card>
      </>
    )
  }

  if (isPending) {
    return <ClaimReviewSkeleton />
  }

  if (isError) {
    return (
      <>
        <PageHeader title="Claim" back={back} />
        <Card>
          <ErrorState error={error} subject="this claim" onRetry={() => void refetch()} />
        </Card>
      </>
    )
  }

  return (
    <>
      <PageHeader
        back={back}
        title={
          <span className="flex flex-wrap items-center gap-3">
            Claim {claim.reference}
            <StatusBadge status={claim.status} />
          </span>
        }
        description={`${claim.member.full_name}, ${claim.member.member_number}`}
      />

      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div className="space-y-6">
          <ClaimSummaryCard claim={claim} />
          <Card>
            <CardHeader title="History" />
            <CardBody>
              <ClaimTimeline claim={claim} />
            </CardBody>
          </Card>
        </div>
        <div className="xl:sticky xl:top-8 xl:self-start">
          <ClaimDecisionPanel claim={claim} />
        </div>
      </div>
    </>
  )
}
