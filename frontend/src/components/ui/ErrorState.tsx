import { RefreshCw, ServerCrash } from 'lucide-react'
import { errorMessage } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { EmptyState } from '@/components/ui/EmptyState'

export interface ErrorStateProps {
  /** The error thrown by the failed request. */
  error: unknown
  /** What could not be loaded, e.g. "members". */
  subject: string
  /** Retries the request. */
  onRetry?: () => void
}

/**
 * Shown when data could not be loaded. States what failed, gives the
 * server's explanation, and offers a retry.
 */
export function ErrorState({ error, subject, onRetry }: ErrorStateProps) {
  return (
    <EmptyState
      icon={<ServerCrash className="h-6 w-6" aria-hidden="true" />}
      title={`Could not load ${subject}`}
      description={errorMessage(error)}
      action={
        onRetry && (
          <Button variant="secondary" icon={<RefreshCw className="h-4 w-4" aria-hidden="true" />} onClick={onRetry}>
            Try again
          </Button>
        )
      }
    />
  )
}
