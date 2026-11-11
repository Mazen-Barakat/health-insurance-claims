import { Card } from '@/components/ui/Card'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'

/**
 * Placeholder with the layout of the claim page, shown while it loads.
 */
export function ClaimReviewSkeleton() {
  return (
    <LoadingRegion label="Loading claim">
      <div className="mb-8 space-y-3">
        <Skeleton className="h-4 w-24" />
        <Skeleton className="h-8 w-72" />
        <Skeleton className="h-4 w-48" />
      </div>
      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div className="space-y-6">
          <Card className="p-6">
            <Skeleton className="h-4 w-32" />
            <Skeleton className="mt-3 h-9 w-56" />
            <div className="mt-8 grid gap-5 sm:grid-cols-2">
              {Array.from({ length: 4 }, (_, index) => (
                <Skeleton key={index} className="h-10 w-full" />
              ))}
            </div>
          </Card>
          <Card className="p-6">
            <Skeleton className="h-5 w-32" />
            <Skeleton className="mt-5 h-16 w-full" />
          </Card>
        </div>
        <Card className="p-6">
          <Skeleton className="h-5 w-32" />
          <Skeleton className="mt-5 h-2 w-full rounded-full" />
          <Skeleton className="mt-6 h-12 w-full rounded-xl" />
          <Skeleton className="mt-3 h-12 w-full rounded-xl" />
        </Card>
      </div>
    </LoadingRegion>
  )
}
