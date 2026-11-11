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
        description="The page you are looking for does not exist or has moved. Use the navigation, or return to the dashboard."
        action={
          <Link to="/" className={buttonClasses('primary')}>
            Back to dashboard
          </Link>
        }
      />
    </Card>
  )
}
