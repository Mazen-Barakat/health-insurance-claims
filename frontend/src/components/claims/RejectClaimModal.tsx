import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { XCircle } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Field, Textarea } from '@/components/ui/Field'
import { fieldDescriptionId } from '@/components/ui/fieldIds'
import { Modal } from '@/components/ui/Modal'
import {
  MAX_REASON_LENGTH,
  rejectClaimSchema,
  SUGGESTED_REJECTION_REASONS,
  type RejectClaimValues,
} from '@/schemas/rejectClaim'

export interface RejectClaimModalProps {
  /** Whether the dialog is shown. */
  open: boolean
  /** Called when the dialog is dismissed. */
  onClose: () => void
  /** Called with the trimmed reason when the reviewer confirms. */
  onConfirm: (reason: string) => void
  /** The rejection is being saved. */
  submitting: boolean
  /** Reference of the claim being rejected, for the heading. */
  reference: string
  /** Suggest the insufficient-benefit reason first. */
  insufficientBenefit?: boolean
  /** Error returned by the server for the reason field. */
  serverError?: string
}

/**
 * Asks for the reason before a claim is rejected. A rejection without a
 * reason is not possible, and the dialog states that the decision is final.
 */
export function RejectClaimModal({
  open,
  onClose,
  onConfirm,
  submitting,
  reference,
  insufficientBenefit = false,
  serverError,
}: RejectClaimModalProps) {
  const {
    register,
    handleSubmit,
    setValue,
    reset,
    watch,
    setError,
    formState: { errors },
  } = useForm<RejectClaimValues>({ resolver: zodResolver(rejectClaimSchema), defaultValues: { reason: '' } })

  useEffect(() => {
    if (open) {
      reset({ reason: '' })
    }
  }, [open, reset])

  useEffect(() => {
    if (serverError) {
      setError('reason', { type: 'server', message: serverError })
    }
  }, [serverError, setError])

  const length = watch('reason').length
  const suggestions = insufficientBenefit
    ? SUGGESTED_REJECTION_REASONS
    : [...SUGGESTED_REJECTION_REASONS.slice(1), SUGGESTED_REJECTION_REASONS[0]]

  return (
    <Modal
      open={open}
      onClose={onClose}
      busy={submitting}
      title={`Reject claim ${reference}`}
      description="The member will not be reimbursed for this claim. This decision is final and cannot be changed later."
      icon={
        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-danger-50 text-danger-600">
          <XCircle className="h-6 w-6" aria-hidden="true" />
        </span>
      }
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            Cancel
          </Button>
          <Button type="submit" form="reject-claim-form" variant="danger" loading={submitting}>
            Reject claim
          </Button>
        </>
      }
    >
      <form
        id="reject-claim-form"
        noValidate
        onSubmit={handleSubmit((values) => onConfirm(values.reason.trim()))}
        className="space-y-4"
      >
        <Field
          htmlFor="rejection-reason"
          label="Reason for rejection"
          required
          error={errors.reason?.message}
          hint={`Explain the decision clearly; it is kept with the claim. ${length}/${MAX_REASON_LENGTH} characters.`}
        >
          <Textarea
            id="rejection-reason"
            rows={4}
            maxLength={MAX_REASON_LENGTH}
            placeholder="e.g. The requested amount exceeds the remaining annual benefit."
            aria-invalid={Boolean(errors.reason)}
            aria-describedby={fieldDescriptionId('rejection-reason')}
            {...register('reason')}
          />
        </Field>
        <div>
          <p className="mb-2 text-xs font-medium uppercase tracking-wide text-ink-500">Common reasons</p>
          <div className="flex flex-wrap gap-2">
            {suggestions.map((reason) => (
              <button
                key={reason}
                type="button"
                onClick={() => setValue('reason', reason, { shouldValidate: true })}
                className="rounded-full border border-ink-200 bg-surface px-3 py-1.5 text-left text-xs font-medium text-ink-600 transition-colors hover:border-danger-200 hover:bg-danger-50 hover:text-danger-700"
              >
                {reason}
              </button>
            ))}
          </div>
        </div>
      </form>
    </Modal>
  )
}
