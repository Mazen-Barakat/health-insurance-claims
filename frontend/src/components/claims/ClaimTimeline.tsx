import { CheckCircle2, Clock, FilePlus2, XCircle, type LucideIcon } from 'lucide-react'
import { useFormatters } from '@/hooks/useSettings'
import type { Claim } from '@/types/api'
import { cn } from '@/utils/cn'

interface TimelineEvent {
  key: string
  title: string
  description: string
  /** ISO timestamp, or null for a step that has not happened yet. */
  at: string | null
  icon: LucideIcon
  tone: string
}

/**
 * The claim's status changes in order, with timestamps: submitted, then
 * approved or rejected. A pending claim shows the decision as the next step.
 * Decisions are final, so a claim has at most two events.
 */
export function ClaimTimeline({ claim }: { claim: Claim }) {
  const { dateTime, timezone } = useFormatters()

  const events: TimelineEvent[] = [
    {
      key: 'submitted',
      title: 'Submitted',
      description: 'Claim recorded and waiting for review.',
      at: claim.submitted_at,
      icon: FilePlus2,
      tone: 'bg-brand-600 text-white',
    },
  ]

  if (claim.status === 'approved') {
    events.push({
      key: 'approved',
      title: 'Approved',
      description: 'Deducted from the remaining benefit. This decision is final.',
      at: claim.reviewed_at,
      icon: CheckCircle2,
      tone: 'bg-success-600 text-white',
    })
  } else if (claim.status === 'rejected') {
    events.push({
      key: 'rejected',
      title: 'Rejected',
      description: claim.rejection_reason ?? '',
      at: claim.reviewed_at,
      icon: XCircle,
      tone: 'bg-danger-600 text-white',
    })
  } else {
    events.push({
      key: 'pending',
      title: 'Awaiting decision',
      description: 'A reviewer can approve or reject this claim.',
      at: null,
      icon: Clock,
      tone: 'bg-surface text-warning-600 ring-2 ring-warning-300',
    })
  }

  return (
    <ol className="relative space-y-6" aria-label="Claim status history">
      {events.map((event, index) => (
        <li key={event.key} className="relative flex gap-4">
          {index < events.length - 1 && (
            <span
              className="absolute left-[1.0625rem] top-10 h-[calc(100%-1rem)] w-0.5 bg-ink-200"
              aria-hidden="true"
            />
          )}
          <span className={cn('relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full', event.tone)}>
            <event.icon className="h-[1.125rem] w-[1.125rem]" aria-hidden="true" />
          </span>
          <div className="min-w-0 pt-1">
            <p className="text-sm font-semibold text-ink-900">{event.title}</p>
            {event.at ? (
              <time dateTime={event.at} className="tabular block text-xs text-ink-500">
                {dateTime(event.at)} ({timezone.replace('_', ' ')})
              </time>
            ) : (
              <p className="text-xs text-ink-500">Not yet decided</p>
            )}
            {event.description && (
              <p
                className={cn(
                  'mt-1.5 text-sm text-ink-600',
                  event.key === 'rejected' &&
                    'rounded-lg border border-danger-100 bg-danger-50/60 px-3 py-2 text-danger-900',
                )}
              >
                {event.key === 'rejected' && <span className="font-semibold">Reason: </span>}
                {event.description}
              </p>
            )}
          </div>
        </li>
      ))}
    </ol>
  )
}
