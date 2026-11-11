import { Card } from '@/components/ui/Card'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'

/**
 * Generic page placeholder shown inside the application shell while a
 * page's code is being downloaded: a title block and a content card.
 */
export function PageSkeleton() {
  return (
    <LoadingRegion label="Loading page">
      <div className="mb-8 space-y-3">
        <Skeleton className="h-8 w-56" />
        <Skeleton className="h-4 w-96 max-w-full" />
      </div>
      <Card className="p-6">
        <div className="space-y-4">
          {Array.from({ length: 6 }, (_, index) => (
            <Skeleton key={index} className="h-5 w-full" />
          ))}
        </div>
      </Card>
    </LoadingRegion>
  )
}
