import { Link } from 'react-router-dom'
import { Compass } from 'lucide-react'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { IMAGES } from '@/utils/constants'

/**
 * Shown for any address that does not match a page.
 */
export function NotFoundPage() {
  useDocumentTitle('Page not found')

  return (
    <Card className="mx-auto mt-10 max-w-xl">
      <EmptyState
        icon={<Compass className="h-5 w-5" aria-hidden="true" />}
        imageUrl={IMAGES.corridor}
        title="Page not found"
        description="This page doesn't exist. It may have moved, or the link may have a typo."
        action={
          <Link to="/" className={buttonClasses('primary')}>
            Back to dashboard
          </Link>
        }
      />
    </Card>
  )
}
