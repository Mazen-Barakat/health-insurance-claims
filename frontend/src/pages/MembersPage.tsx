import { useState } from 'react'
import { Search, SearchX, Users, X } from 'lucide-react'
import { PageHeader } from '@/components/layout/PageHeader'
import { MemberCard, MemberCardSkeleton } from '@/components/members/MemberCard'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { Input } from '@/components/ui/Field'
import { LoadingRegion } from '@/components/ui/Skeleton'
import { useDebouncedValue } from '@/hooks/useDebouncedValue'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useMembers } from '@/hooks/useMembers'
import { cn } from '@/utils/cn'
import { IMAGES } from '@/utils/constants'
import { pluralise } from '@/utils/format'

/**
 * Members list: every insured member with coverage dates, annual limit and
 * remaining benefit, searchable by name or member number.
 */
export function MembersPage() {
  useDocumentTitle('Members')

  const [searchText, setSearchText] = useState('')
  const search = useDebouncedValue(searchText.trim())
  const { data: members, isPending, isError, error, refetch, isPlaceholderData } = useMembers(search)

  return (
    <>
      <PageHeader
        title="Members"
        description="Coverage for every insured member: coverage dates, annual limit and the benefit still available."
      />

      <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="w-full sm:max-w-sm">
          <label htmlFor="member-search" className="sr-only">
            Search members by name or member number
          </label>
          <Input
            id="member-search"
            type="search"
            autoComplete="off"
            placeholder="Search by name or member number"
            value={searchText}
            onChange={(event) => setSearchText(event.target.value)}
            leading={<Search className="h-4 w-4" aria-hidden="true" />}
          />
        </div>
        {members && (
          <p className="text-sm text-slate-500" aria-live="polite">
            {pluralise(members.length, 'member')}
            {search && ' found'}
          </p>
        )}
      </div>

      {isPending ? (
        <LoadingRegion label="Loading members">
          <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            {Array.from({ length: 6 }, (_, index) => (
              <MemberCardSkeleton key={index} />
            ))}
          </div>
        </LoadingRegion>
      ) : isError ? (
        <Card>
          <ErrorState error={error} subject="members" onRetry={() => void refetch()} />
        </Card>
      ) : members.length === 0 ? (
        <Card>
          {search ? (
            <EmptyState
              icon={<SearchX className="h-6 w-6" aria-hidden="true" />}
              title="No members match your search"
              description={
                <>
                  Nothing matches <span className="font-semibold text-slate-700">"{search}"</span>. Check the spelling,
                  or search by member number such as MBR-100001.
                </>
              }
              action={
                <Button
                  variant="secondary"
                  icon={<X className="h-4 w-4" aria-hidden="true" />}
                  onClick={() => setSearchText('')}
                >
                  Clear search
                </Button>
              }
            />
          ) : (
            <EmptyState
              icon={<Users className="h-5 w-5" aria-hidden="true" />}
              imageUrl={IMAGES.stethoscope}
              title="No members yet"
              description="Members appear here once they have been added to the system. Member registration is handled outside this application."
            />
          )}
        </Card>
      ) : (
        <ul
          className={cn(
            'grid gap-6 transition-opacity duration-150 md:grid-cols-2 xl:grid-cols-3',
            isPlaceholderData && 'opacity-60',
          )}
        >
          {members.map((member) => (
            <li key={member.id}>
              <MemberCard member={member} />
            </li>
          ))}
        </ul>
      )}
    </>
  )
}
