import { useState } from 'react'
import { Link } from 'react-router-dom'
import { ClipboardList, FilePlus2 } from 'lucide-react'
import { ClaimsTable } from '@/components/claims/ClaimsTable'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { Pagination } from '@/components/ui/Pagination'
import { useClaims } from '@/hooks/useClaims'
import type { Member } from '@/types/api'
import { IMAGES } from '@/utils/constants'

/** Claims shown per page in a member's history. */
const PAGE_SIZE = 8

/**
 * Every claim submitted for one member, newest first, with paging.
 */
export function MemberClaimsHistory({ member }: { member: Member }) {
  const [page, setPage] = useState(1)
  const { data, isPending, isError, error, refetch, isPlaceholderData } = useClaims({
    member_id: member.id,
    page,
    per_page: PAGE_SIZE,
  })

  return (
    <Card>
      <CardHeader
        title="Claims"
        description="Newest first."
        action={
          <Link
            to={`/claims?member_number=${encodeURIComponent(member.member_number)}`}
            className={buttonClasses('secondary', 'sm')}
          >
            Open in claims list
          </Link>
        }
      />
      {isError ? (
        <ErrorState error={error} subject="this member's claims" onRetry={() => void refetch()} />
      ) : (
        <>
          <ClaimsTable
            caption={`Claims submitted for ${member.full_name}`}
            claims={data?.data ?? []}
            loading={isPending}
            refreshing={isPlaceholderData}
            hideMember
            skeletonRows={4}
            empty={
              <EmptyState
                icon={<ClipboardList className="h-5 w-5" aria-hidden="true" />}
                imageUrl={IMAGES.desk}
                title="No claims yet"
                description={`Nothing has been claimed for ${member.full_name} so far.`}
                action={
                  <Link to={`/claims/new?member=${member.id}`} className={buttonClasses('primary')}>
                    <FilePlus2 className="h-4 w-4" aria-hidden="true" />
                    Submit the first claim
                  </Link>
                }
              />
            }
          />
          {data && data.meta.last_page > 1 && (
            <Pagination meta={data.meta} onPageChange={setPage} itemLabel="claims" disabled={isPlaceholderData} />
          )}
        </>
      )}
    </Card>
  )
}
