import { Card } from '@/components/ui/Card'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'

/**
 * Placeholder with the layout of the member page, shown while it loads.
 */
export function MemberDetailSkeleton() {
  return (
    <LoadingRegion label="Loading member">
      <div className="mb-8 space-y-3">
        <Skeleton className="h-4 w-28" />
        <Skeleton className="h-8 w-64" />
        <Skeleton className="h-4 w-40" />
      </div>
      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <Card className="p-6">
          <Skeleton className="h-5 w-32" />
          <Skeleton className="mt-6 h-9 w-56" />
          <Skeleton className="mt-4 h-2.5 w-full rounded-full" />
          <div className="mt-6 grid gap-5 sm:grid-cols-2">
            {Array.from({ length: 4 }, (_, index) => (
              <Skeleton key={index} className="h-10 w-full" />
            ))}
          </div>
        </Card>
        <Card className="p-6">
          <Skeleton className="h-5 w-32" />
          <div className="mt-5 space-y-4">
            {Array.from({ length: 3 }, (_, index) => (
              <Skeleton key={index} className="h-10 w-full" />
            ))}
          </div>
        </Card>
      </div>
      <Card className="mt-6 p-6">
        <Skeleton className="h-5 w-32" />
        <div className="mt-5 space-y-4">
          {Array.from({ length: 4 }, (_, index) => (
            <Skeleton key={index} className="h-5 w-full" />
          ))}
        </div>
      </Card>
    </LoadingRegion>
  )
}
