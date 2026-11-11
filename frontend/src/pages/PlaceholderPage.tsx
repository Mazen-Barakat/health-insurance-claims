import { Hammer } from 'lucide-react'
import { PageHeader } from '@/components/layout/PageHeader'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

/**
 * Temporary stand-in for a page that has not been built yet.
 */
export function PlaceholderPage({ title }: { title: string }) {
  useDocumentTitle(title)

  return (
    <>
      <PageHeader title={title} />
      <Card>
        <EmptyState
          icon={<Hammer className="h-6 w-6" aria-hidden="true" />}
          title="This page is being built"
          description="It will be available shortly."
        />
      </Card>
    </>
  )
}
