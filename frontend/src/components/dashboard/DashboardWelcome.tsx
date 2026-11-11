import { useState } from 'react'
import { Link } from 'react-router-dom'
import { FilePlus2, ListChecks } from 'lucide-react'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card } from '@/components/ui/Card'
import { Skeleton } from '@/components/ui/Skeleton'
import { useFormatters } from '@/hooks/useSettings'
import { IMAGES } from '@/utils/constants'
import { formatWaitingTime, greeting, pluralise } from '@/utils/format'

export interface DashboardWelcomeProps {
  /** Number of claims waiting for a decision, or undefined while loading. */
  pendingCount: number | undefined
  /** Submission time of the oldest pending claim, if there is one. */
  oldestPendingSince: string | undefined
}

/**
 * Opening panel of the dashboard: a greeting, today's workload in one plain
 * sentence, and the two things people come here to do.
 */
export function DashboardWelcome({ pendingCount, oldestPendingSince }: DashboardWelcomeProps) {
  const { timezone } = useFormatters()
  const [imageFailed, setImageFailed] = useState(false)

  return (
    <Card className="flex overflow-hidden">
      <div className="flex min-w-0 flex-1 flex-col justify-center p-6 sm:p-8">
        <h1 className="text-2xl font-bold tracking-tight text-ink-900 sm:text-[1.75rem]">{greeting(timezone)}</h1>

        {pendingCount === undefined ? (
          <Skeleton className="mt-3 h-5 w-72 max-w-full" />
        ) : (
          <p className="mt-2 max-w-xl text-base text-ink-600">
            {pendingCount === 0 ? (
              'Every claim has been reviewed. New claims will show up here.'
            ) : (
              <>
                <span className="font-semibold text-ink-900">
                  {pluralise(pendingCount, 'claim is', 'claims are')} waiting for a decision.
                </span>
                {oldestPendingSince && ` The oldest has been waiting ${formatWaitingTime(oldestPendingSince)}.`}
              </>
            )}
          </p>
        )}

        <div className="mt-6 flex flex-wrap gap-3">
          <Link to="/claims?status=pending&sort=submitted_at&direction=asc" className={buttonClasses('primary')}>
            <ListChecks className="h-4 w-4" aria-hidden="true" />
            Review claims
          </Link>
          <Link to="/claims/new" className={buttonClasses('secondary')}>
            <FilePlus2 className="h-4 w-4" aria-hidden="true" />
            Submit a claim
          </Link>
        </div>
      </div>

      {!imageFailed && (
        <div className="relative hidden w-64 shrink-0 md:block lg:w-80">
          <img
            src={IMAGES.hero}
            alt=""
            width={320}
            height={213}
            onError={() => setImageFailed(true)}
            className="absolute inset-0 h-full w-full object-cover"
          />
        </div>
      )}
    </Card>
  )
}
