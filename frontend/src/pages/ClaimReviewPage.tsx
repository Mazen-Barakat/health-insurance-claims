import { useState, type ReactNode } from 'react'
import { Link, useParams } from 'react-router-dom'
import { toast } from 'sonner'
import {
  Building2,
  CalendarDays,
  CheckCircle2,
  FileQuestion,
  Gavel,
  History,
  Lock,
  Receipt,
  ShieldCheck,
  UserRound,
  XCircle,
  type LucideIcon,
} from 'lucide-react'
import { isApiError } from '@/api/client'
import { ApproveClaimModal } from '@/components/claims/ApproveClaimModal'
import { ClaimTimeline } from '@/components/claims/ClaimTimeline'
import { RejectClaimModal } from '@/components/claims/RejectClaimModal'
import { StatusBadge } from '@/components/claims/StatusBadge'
import { PageHeader } from '@/components/layout/PageHeader'
import { BenefitProgress } from '@/components/members/BenefitProgress'
import { Alert } from '@/components/ui/Alert'
import { Button } from '@/components/ui/Button'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'
import { useApproveClaim, useRejectClaim } from '@/hooks/useClaimMutations'
import { useClaim } from '@/hooks/useClaims'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useFormatters } from '@/hooks/useSettings'
import type { ClaimDetail } from '@/types/api'
import { formatDate, formatPeriod } from '@/utils/format'
import { subtractAmounts } from '@/utils/money'

/**
 * Claim review: everything a reviewer needs to decide, the decision
 * controls, and the claim's status history.
 *
 * Approval is offered only when the policy's remaining benefit covers the
 * amount; otherwise the page explains why and offers rejection instead.
 * The server re-checks every decision, so a refusal caused by another
 * reviewer acting at the same time is explained rather than hidden.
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
            title="This claim does not exist"
            description="The link may be out of date. Search the claims list by member number to find it."
            action={
              <Link to="/claims" className={buttonClasses('primary')}>
                View all claims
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
        description={`${claim.member.full_name} · ${claim.member.member_number}`}
      />

      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div className="space-y-6">
          <ClaimDetailsCard claim={claim} />
          <BenefitCard claim={claim} />
        </div>
        <div className="space-y-6">
          <DecisionCard claim={claim} />
          <Card>
            <CardHeader icon={<History className="h-5 w-5" aria-hidden="true" />} title="Status history" />
            <CardBody>
              <ClaimTimeline claim={claim} />
            </CardBody>
          </Card>
        </div>
      </div>
    </>
  )
}

/**
 * What is being claimed: member, provider, treatment date and amount.
 */
function ClaimDetailsCard({ claim }: { claim: ClaimDetail }) {
  const { money, dateTime } = useFormatters()

  return (
    <Card>
      <CardHeader icon={<Receipt className="h-5 w-5" aria-hidden="true" />} title="Claim details" />
      <CardBody>
        <div className="mb-6 rounded-2xl bg-gradient-to-br from-brand-50 to-white p-5 ring-1 ring-inset ring-brand-100">
          <p className="text-sm font-medium text-brand-700">Requested reimbursement</p>
          <p className="tabular mt-1 text-3xl font-bold tracking-tight text-slate-900">{money(claim.amount)}</p>
          <p className="mt-1 text-sm text-slate-500">Submitted {dateTime(claim.submitted_at)}</p>
        </div>
        <dl className="grid gap-5 sm:grid-cols-2">
          <Detail icon={UserRound} label="Member">
            <Link to={`/members/${claim.member.id}`} className="rounded-sm font-medium text-brand-700 hover:underline">
              {claim.member.full_name}
            </Link>
            <span className="tabular block text-sm text-slate-500">{claim.member.member_number}</span>
          </Detail>
          <Detail icon={Building2} label="Healthcare provider">
            {claim.provider.name}
          </Detail>
          <Detail icon={CalendarDays} label="Treatment date">
            {formatDate(claim.treatment_date)}
          </Detail>
          <Detail icon={ShieldCheck} label="Policy">
            <span className="tabular">{claim.policy.policy_number}</span>
            <span className="tabular block text-sm text-slate-500">
              {formatPeriod(claim.policy.coverage_start, claim.policy.coverage_end)}
            </span>
          </Detail>
        </dl>
      </CardBody>
    </Card>
  )
}

/**
 * The benefit position of the claim's policy, and the effect of approval.
 */
function BenefitCard({ claim }: { claim: ClaimDetail }) {
  const { money } = useFormatters()
  const { review } = claim

  return (
    <Card>
      <CardHeader
        icon={<ShieldCheck className="h-5 w-5" aria-hidden="true" />}
        title="Policy benefit"
        description={`Annual limit ${money(review.annual_limit)} for ${formatPeriod(claim.policy.coverage_start, claim.policy.coverage_end)}`}
      />
      <CardBody className="space-y-5">
        <BenefitProgress policy={review} variant="full" />
        {claim.status === 'pending' && (
          <dl className="tabular grid gap-3 text-sm sm:grid-cols-3">
            <div className="rounded-xl bg-surface-muted p-4">
              <dt className="text-slate-500">Remaining now</dt>
              <dd className="mt-1 font-semibold text-slate-900">{money(review.remaining_benefit)}</dd>
            </div>
            <div className="rounded-xl bg-surface-muted p-4">
              <dt className="text-slate-500">This claim</dt>
              <dd className="mt-1 font-semibold text-slate-900">{money(claim.amount)}</dd>
            </div>
            <div className="rounded-xl bg-surface-muted p-4">
              <dt className="text-slate-500">{review.can_approve ? 'Left if approved' : 'Shortfall'}</dt>
              <dd
                className={
                  review.can_approve ? 'mt-1 font-semibold text-slate-900' : 'mt-1 font-semibold text-rose-700'
                }
              >
                {review.can_approve
                  ? money(subtractAmounts(review.remaining_benefit, claim.amount))
                  : money(subtractAmounts(claim.amount, review.remaining_benefit))}
              </dd>
            </div>
          </dl>
        )}
      </CardBody>
    </Card>
  )
}

/**
 * The decision controls for a pending claim, or the final decision.
 */
function DecisionCard({ claim }: { claim: ClaimDetail }) {
  const { money, dateTime } = useFormatters()
  const [dialog, setDialog] = useState<'approve' | 'reject' | null>(null)
  const [refusal, setRefusal] = useState<string | null>(null)
  const approve = useApproveClaim(claim.id)
  const reject = useRejectClaim(claim.id)
  const { review } = claim

  const rejectFieldError =
    isApiError(reject.error) && reject.error.fieldErrors.reason ? reject.error.fieldErrors.reason[0] : undefined

  function handleApprove() {
    approve.mutate(undefined, {
      onSuccess: (updated) => {
        setDialog(null)
        setRefusal(null)
        toast.success(`Claim ${updated.reference} approved`, {
          description: `${money(updated.amount)} reimbursed. Remaining benefit: ${money(updated.review.remaining_benefit)}.`,
        })
      },
      onError: (error) => {
        setDialog(null)
        const message = isApiError(error) ? error.message : 'The approval could not be saved. Please try again.'
        setRefusal(message)
        toast.error('Approval refused', { description: message })
      },
    })
  }

  function handleReject(reason: string) {
    reject.mutate(reason, {
      onSuccess: (updated) => {
        setDialog(null)
        setRefusal(null)
        toast.success(`Claim ${updated.reference} rejected`, {
          description: 'The reason has been recorded. The remaining benefit is unchanged.',
        })
      },
      onError: (error) => {
        if (isApiError(error) && error.fieldErrors.reason) {
          return // shown in the dialog next to the reason field
        }
        setDialog(null)
        const message = isApiError(error) ? error.message : 'The rejection could not be saved. Please try again.'
        setRefusal(message)
        toast.error('Rejection refused', { description: message })
      },
    })
  }

  if (claim.status !== 'pending') {
    const approved = claim.status === 'approved'

    return (
      <Card>
        <CardHeader icon={<Gavel className="h-5 w-5" aria-hidden="true" />} title="Decision" />
        <CardBody className="space-y-4">
          <Alert
            tone={approved ? 'success' : 'danger'}
            title={approved ? `Approved for ${money(claim.amount)}` : 'Rejected'}
          >
            {approved
              ? 'The amount has been deducted from the remaining benefit.'
              : `Reason: ${claim.rejection_reason ?? '—'}`}
            {claim.reviewed_at && <span className="mt-1 block text-xs opacity-80">{dateTime(claim.reviewed_at)}</span>}
          </Alert>
          <p className="flex items-start gap-2 text-sm text-slate-500">
            <Lock className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            Decisions are final. This claim cannot be changed or reviewed again.
          </p>
        </CardBody>
      </Card>
    )
  }

  return (
    <Card className="ring-1 ring-amber-200">
      <CardHeader
        icon={<Gavel className="h-5 w-5" aria-hidden="true" />}
        title="Review this claim"
        description="Approve to reimburse in full, or reject with a reason. Decisions are final."
      />
      <CardBody className="space-y-4">
        {refusal && (
          <Alert tone="danger" title="The last action was refused">
            {refusal} The figures on this page have been refreshed.
          </Alert>
        )}

        {!review.can_approve && review.approval_blocked_reason && (
          <Alert tone="warning" title="Not enough benefit to approve">
            {review.approval_blocked_reason} You can reject the claim with a reason.
          </Alert>
        )}

        <div className="grid gap-3">
          <Button
            variant="success"
            size="lg"
            icon={<CheckCircle2 className="h-5 w-5" aria-hidden="true" />}
            disabled={!review.can_approve}
            aria-describedby={!review.can_approve ? 'approval-unavailable' : undefined}
            onClick={() => setDialog('approve')}
          >
            Approve claim
          </Button>
          {!review.can_approve && (
            <p id="approval-unavailable" className="sr-only">
              Approval is unavailable because the amount exceeds the remaining benefit.
            </p>
          )}
          <Button
            variant="secondary"
            size="lg"
            className="text-rose-700 hover:border-rose-200 hover:bg-rose-50"
            icon={<XCircle className="h-5 w-5" aria-hidden="true" />}
            disabled={!review.can_reject}
            onClick={() => {
              reject.reset()
              setDialog('reject')
            }}
          >
            Reject claim
          </Button>
        </div>
      </CardBody>

      <ApproveClaimModal
        open={dialog === 'approve'}
        onClose={() => setDialog(null)}
        onConfirm={handleApprove}
        submitting={approve.isPending}
        claim={claim}
      />
      <RejectClaimModal
        open={dialog === 'reject'}
        onClose={() => setDialog(null)}
        onConfirm={handleReject}
        submitting={reject.isPending}
        reference={claim.reference}
        insufficientBenefit={!review.can_approve}
        serverError={rejectFieldError}
      />
    </Card>
  )
}

/**
 * One labelled detail with an icon.
 */
function Detail({ icon: Icon, label, children }: { icon: LucideIcon; label: string; children: ReactNode }) {
  return (
    <div className="flex gap-3">
      <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-sunken text-slate-500">
        <Icon className="h-4 w-4" aria-hidden="true" />
      </span>
      <div className="min-w-0">
        <dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</dt>
        <dd className="mt-0.5 font-medium text-slate-900">{children}</dd>
      </div>
    </div>
  )
}

/**
 * Placeholder with the layout of the review page, shown while it loads.
 */
function ClaimReviewSkeleton() {
  return (
    <LoadingRegion label="Loading claim">
      <div className="mb-8 space-y-3">
        <Skeleton className="h-4 w-24" />
        <Skeleton className="h-8 w-72" />
        <Skeleton className="h-4 w-48" />
      </div>
      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div className="space-y-6">
          <Card className="p-6">
            <Skeleton className="h-5 w-32" />
            <Skeleton className="mt-6 h-28 w-full rounded-2xl" />
            <div className="mt-6 grid gap-5 sm:grid-cols-2">
              {Array.from({ length: 4 }, (_, index) => (
                <Skeleton key={index} className="h-12 w-full" />
              ))}
            </div>
          </Card>
          <Card className="p-6">
            <Skeleton className="h-5 w-32" />
            <Skeleton className="mt-6 h-9 w-56" />
            <Skeleton className="mt-4 h-2.5 w-full rounded-full" />
          </Card>
        </div>
        <Card className="p-6">
          <Skeleton className="h-5 w-40" />
          <Skeleton className="mt-6 h-12 w-full rounded-xl" />
          <Skeleton className="mt-3 h-12 w-full rounded-xl" />
        </Card>
      </div>
    </LoadingRegion>
  )
}
