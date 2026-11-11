import { Link } from 'react-router-dom'
import { Alert } from '@/components/ui/Alert'
import { useFormatters } from '@/hooks/useSettings'
import type { ClaimStatus } from '@/types/api'
import { STATUS_LABELS } from '@/utils/constants'

/** The fields of a matching claim that the notice needs. */
export interface DuplicateReference {
  id: number
  reference: string
  status: ClaimStatus
  submitted_at: string
}

export interface PossibleDuplicatesNoticeProps {
  /** Matching claims; the notice renders nothing when empty. */
  duplicates: DuplicateReference[]
  /** "form" before submitting, "review" on an existing claim. */
  context: 'form' | 'review'
}

/**
 * Warns that a claim may have been entered twice: another claim has the same
 * member, provider, treatment date and amount. It only informs, because two
 * identical treatments on the same day can be real.
 */
export function PossibleDuplicatesNotice({ duplicates, context }: PossibleDuplicatesNoticeProps) {
  const { dateTime } = useFormatters()

  if (duplicates.length === 0) {
    return null
  }

  return (
    <Alert
      tone="warning"
      title={duplicates.length === 1 ? 'This may be a duplicate' : `This may duplicate ${duplicates.length} claims`}
    >
      <p>
        {duplicates.length === 1 ? 'Another claim has' : 'These claims have'} the same member, provider, treatment date
        and amount.{' '}
        {context === 'form'
          ? 'Check it is a different treatment before you submit.'
          : 'Check it is a different treatment before you decide.'}
      </p>
      <ul className="mt-2 space-y-1">
        {duplicates.map((duplicate) => (
          <li key={duplicate.id}>
            <Link
              to={`/claims/${duplicate.id}`}
              target={context === 'form' ? '_blank' : undefined}
              rel={context === 'form' ? 'noreferrer' : undefined}
              className="rounded-sm font-semibold underline underline-offset-2"
            >
              {duplicate.reference}
            </Link>{' '}
            <span className="tabular">
              {STATUS_LABELS[duplicate.status].toLowerCase()}, submitted {dateTime(duplicate.submitted_at)}
            </span>
          </li>
        ))}
      </ul>
    </Alert>
  )
}
