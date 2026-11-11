import { Link, useParams } from 'react-router-dom'
import { FilePlus2, UserX } from 'lucide-react'
import { isApiError } from '@/api/client'
import { PageHeader } from '@/components/layout/PageHeader'
import { MemberClaimsHistory } from '@/components/members/MemberClaimsHistory'
import { MemberCoverageCard } from '@/components/members/MemberCoverageCard'
import { MemberDetailSkeleton } from '@/components/members/MemberDetailSkeleton'
import { MemberDetailsCard } from '@/components/members/MemberDetailsCard'
import { PoliciesTable } from '@/components/members/PoliciesTable'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useMember } from '@/hooks/useMembers'

/**
 * Member page: coverage and remaining benefit, personal details, any
 * earlier policies, and every claim submitted for the member.
 */
export function MemberDetailPage() {
  const memberId = Number(useParams().memberId)
  const { data: member, isPending, isError, error, refetch } = useMember(memberId)

  useDocumentTitle(member?.full_name ?? 'Member')

  const back = { to: '/members', label: 'All members' }

  if (!Number.isInteger(memberId) || memberId <= 0 || (isApiError(error) && error.status === 404)) {
    return (
      <>
        <PageHeader title="Member not found" back={back} />
        <Card>
          <EmptyState
            icon={<UserX className="h-6 w-6" aria-hidden="true" />}
            title="We couldn't find this member"
            description="The link may be out of date. Go back to the members list and search by name or member number."
            action={
              <Link to="/members" className={buttonClasses('primary')}>
                Go to members
              </Link>
            }
          />
        </Card>
      </>
    )
  }

  if (isPending) {
    return <MemberDetailSkeleton />
  }

  if (isError) {
    return (
      <>
        <PageHeader title="Member" back={back} />
        <Card>
          <ErrorState error={error} subject="this member" onRetry={() => void refetch()} />
        </Card>
      </>
    )
  }

  return (
    <>
      <PageHeader
        back={back}
        title={member.full_name}
        description={`Member ${member.member_number}`}
        actions={
          <Link to={`/claims/new?member=${member.id}`} className={buttonClasses('primary')}>
            <FilePlus2 className="h-4 w-4" aria-hidden="true" />
            Submit a claim
          </Link>
        }
      />

      <div className="space-y-6">
        <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
          <MemberCoverageCard member={member} />
          <MemberDetailsCard member={member} />
        </div>

        {member.policies.length > 1 && (
          <Card>
            <CardHeader
              title="All policies"
              description="Each policy has its own annual limit. A claim uses the policy that covered its treatment date."
            />
            <PoliciesTable policies={member.policies} />
          </Card>
        )}

        <MemberClaimsHistory member={member} />
      </div>
    </>
  )
}
