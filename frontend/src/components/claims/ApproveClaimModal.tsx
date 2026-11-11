import { CheckCircle2 } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Modal } from '@/components/ui/Modal'
import { useFormatters } from '@/hooks/useSettings'
import type { ClaimDetail } from '@/types/api'
import { subtractAmounts } from '@/utils/money'

export interface ApproveClaimModalProps {
  /** Whether the dialog is shown. */
  open: boolean
  /** Called when the dialog is dismissed. */
  onClose: () => void
  /** Called when the reviewer confirms the approval. */
  onConfirm: () => void
  /** The approval is being saved. */
  submitting: boolean
  /** The claim being approved. */
  claim: ClaimDetail
}

/**
 * Confirms an approval and shows its effect on the remaining benefit before
 * the reviewer commits to a decision that cannot be undone.
 */
export function ApproveClaimModal({ open, onClose, onConfirm, submitting, claim }: ApproveClaimModalProps) {
  const { money } = useFormatters()
  const remaining = claim.review.remaining_benefit

  return (
    <Modal
      open={open}
      onClose={onClose}
      busy={submitting}
      title={`Approve claim ${claim.reference}`}
      description="The full amount will be reimbursed and deducted from the member's remaining benefit. This decision is final."
      icon={
        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
          <CheckCircle2 className="h-6 w-6" aria-hidden="true" />
        </span>
      }
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            Cancel
          </Button>
          <Button variant="success" onClick={onConfirm} loading={submitting}>
            Approve {money(claim.amount)}
          </Button>
        </>
      }
    >
      <dl className="tabular divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm">
        <div className="flex justify-between gap-4 px-4 py-3">
          <dt className="text-slate-500">Remaining benefit now</dt>
          <dd className="font-medium text-slate-900">{money(remaining)}</dd>
        </div>
        <div className="flex justify-between gap-4 px-4 py-3">
          <dt className="text-slate-500">This claim</dt>
          <dd className="font-medium text-rose-700">− {money(claim.amount)}</dd>
        </div>
        <div className="flex justify-between gap-4 bg-slate-50/70 px-4 py-3">
          <dt className="font-semibold text-slate-700">Remaining after approval</dt>
          <dd className="font-semibold text-slate-900">{money(subtractAmounts(remaining, claim.amount))}</dd>
        </div>
      </dl>
      <p className="mt-3 text-xs text-slate-500">
        Figures are rechecked when you confirm. If another reviewer has used the benefit in the meantime, the approval
        will be refused and you will see why.
      </p>
    </Modal>
  )
}
