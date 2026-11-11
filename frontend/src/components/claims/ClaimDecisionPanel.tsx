import { useState } from 'react'
import { toast } from 'sonner'
import { CheckCircle2, Lock, XCircle } from 'lucide-react'
import { isApiError } from '@/api/client'
import { ApproveClaimModal } from '@/components/claims/ApproveClaimModal'
import { PossibleDuplicatesNotice } from '@/components/claims/PossibleDuplicatesNotice'
import { RejectClaimModal } from '@/components/claims/RejectClaimModal'
import { Alert } from '@/components/ui/Alert'
import { Button } from '@/components/ui/Button'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { useApproveClaim, useRejectClaim } from '@/hooks/useClaimMutations'
import { useFormatters } from '@/hooks/useSettings'
import type { ClaimDetail } from '@/types/api'
import { subtractAmounts } from '@/utils/money'

/**
 * Where a reviewer decides. Shows what is left on the policy and what the
 * decision would do to it, then offers Approve and Reject. When the benefit
 * is too low, Approve is disabled and the reason is given in one sentence.
 * Once decided, it shows the final decision instead.
 */
export function ClaimDecisionPanel({ claim }: { claim: ClaimDetail }) {
  const { money, dateTime } = useFormatters()
  const [dialog, setDialog] = useState<'approve' | 'reject' | null>(null)
  const [refusal, setRefusal] = useState<string | null>(null)
  const approve = useApproveClaim(claim.id)
  const reject = useRejectClaim(claim.id)
  const { review } = claim
  const remaining = review.remaining_benefit

  const rejectFieldError =
    isApiError(reject.error) && reject.error.fieldErrors.reason ? reject.error.fieldErrors.reason[0] : undefined

  function handleApprove() {
    approve.mutate(undefined, {
      onSuccess: (updated) => {
        setDialog(null)
        setRefusal(null)
        toast.success(`Claim ${updated.reference} approved`, {
          description: `${money(updated.amount)} will be paid back. ${money(updated.review.remaining_benefit)} is left on the policy.`,
        })
      },
      onError: (error) => {
        setDialog(null)
        const message = isApiError(error) ? error.message : 'The approval could not be saved. Please try again.'
        setRefusal(message)
        toast.error('The claim was not approved', { description: message })
      },
    })
  }

  function handleReject(reason: string) {
    reject.mutate(reason, {
      onSuccess: (updated) => {
        setDialog(null)
        setRefusal(null)
        toast.success(`Claim ${updated.reference} rejected`, {
          description: 'The reason is saved with the claim. The benefit left on the policy has not changed.',
        })
      },
      onError: (error) => {
        if (isApiError(error) && error.fieldErrors.reason) {
          return // shown in the dialog, next to the reason
        }
        setDialog(null)
        const message = isApiError(error) ? error.message : 'The rejection could not be saved. Please try again.'
        setRefusal(message)
        toast.error('The claim was not rejected', { description: message })
      },
    })
  }

  const benefit = (
    <div>
      <div className="flex items-baseline justify-between gap-3">
        <p className="text-sm text-ink-500">Left on this policy</p>
        <p className="tabular text-lg font-bold text-ink-900">{money(remaining)}</p>
      </div>
      <ProgressBar
        className="mt-2"
        size="sm"
        value={review.used_percentage}
        tone={review.used_percentage >= 90 ? 'danger' : review.used_percentage >= 70 ? 'warning' : 'brand'}
        label="Annual limit used"
        valueText={`${money(review.approved_total)} of ${money(review.annual_limit)} used`}
      />
      <p className="tabular mt-1.5 text-xs text-ink-500">
        {money(review.approved_total)} of {money(review.annual_limit)} used this year
      </p>
    </div>
  )

  if (claim.status !== 'pending') {
    const approved = claim.status === 'approved'

    return (
      <Card>
        <CardHeader title="Decision" />
        <CardBody className="space-y-5">
          <Alert
            tone={approved ? 'success' : 'danger'}
            title={approved ? `Approved for ${money(claim.amount)}` : 'Rejected'}
          >
            {approved ? 'The full amount is paid back to the member.' : claim.rejection_reason}
            {claim.reviewed_at && <span className="tabular mt-1 block text-xs">{dateTime(claim.reviewed_at)}</span>}
          </Alert>
          {benefit}
          <p className="flex items-start gap-2 text-sm text-ink-500">
            <Lock className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            Decisions are final, so this claim can no longer be changed.
          </p>
        </CardBody>
      </Card>
    )
  }

  const shortBy = subtractAmounts(claim.amount, remaining)

  return (
    <Card className="border-warning-200">
      <CardHeader title="Your decision" description="Approving pays back the full amount. Decisions can't be undone." />
      <CardBody className="space-y-5">
        {benefit}

        <PossibleDuplicatesNotice duplicates={review.possible_duplicates} context="review" />

        {refusal && (
          <Alert tone="danger" title="That didn't go through">
            {refusal} The figures on this page are now up to date.
          </Alert>
        )}

        {review.can_approve ? (
          <p className="tabular rounded-lg bg-ink-50 px-4 py-3 text-sm text-ink-700">
            If you approve,{' '}
            <span className="font-semibold text-ink-900">{money(subtractAmounts(remaining, claim.amount))}</span> will
            be left on the policy.
          </p>
        ) : (
          <Alert tone="warning" title="This claim can't be approved">
            It is {money(shortBy)} more than the {money(remaining)} left on the policy. You can reject it and explain
            why.
          </Alert>
        )}

        <div className="grid gap-3">
          <Button
            variant="success"
            size="lg"
            icon={<CheckCircle2 className="h-5 w-5" aria-hidden="true" />}
            disabled={!review.can_approve}
            onClick={() => setDialog('approve')}
          >
            Approve claim
          </Button>
          <Button
            variant="secondary"
            size="lg"
            className="text-danger-700 hover:border-danger-200 hover:bg-danger-50"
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
