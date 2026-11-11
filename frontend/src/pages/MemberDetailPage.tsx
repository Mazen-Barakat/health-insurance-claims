import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import {
  Cake,
  CalendarRange,
  CircleDollarSign,
  ClipboardList,
  FilePlus2,
  Hourglass,
  IdCard,
  Mail,
  ScrollText,
  ShieldCheck,
  ShieldOff,
  UserX,
  type LucideIcon,
} from 'lucide-react'
import { isApiError } from '@/api/client'
import { ClaimsTable } from '@/components/claims/ClaimsTable'
import { PageHeader } from '@/components/layout/PageHeader'
import { BenefitProgress } from '@/components/members/BenefitProgress'
import { CoverageBadge } from '@/components/members/CoverageBadge'
import { MemberAvatar } from '@/components/members/MemberAvatar'
import { PoliciesTable } from '@/components/members/PoliciesTable'
import { Alert } from '@/components/ui/Alert'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { Pagination } from '@/components/ui/Pagination'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'
import { useClaims } from '@/hooks/useClaims'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useMember } from '@/hooks/useMembers'
import { useFormatters } from '@/hooks/useSettings'
import type { Member } from '@/types/api'
import { IMAGES } from '@/utils/constants'
import { formatDate, formatPeriod } from '@/utils/format'

/** Claims shown per page in a member's history. */
const HISTORY_PAGE_SIZE = 8

/**
 * Member page: identity, current coverage with remaining benefit, every
 * policy held, and the member's claims history.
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
            title="This member does not exist"
            description="The link may be out of date. Go back to the members list to find the member you are looking for."
            action={
              <Link to="/members" className={buttonClasses('primary')}>
                View all members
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

      <div className="grid gap-6 xl:grid-cols-3">
        <ProfileCard member={member} />
        <CoverageCard member={member} />
      </div>

      {member.policies.length > 0 && (
        <Card className="mt-6">
          <CardHeader
            icon={<ScrollText className="h-5 w-5" aria-hidden="true" />}
            title="Policies"
            description="Each policy has its own annual limit. A claim draws on the policy that covered its treatment date."
          />
          <PoliciesTable policies={member.policies} />
        </Card>
      )}

      <ClaimsHistory member={member} />
    </>
  )
}

/**
 * Who the member is.
 */
function ProfileCard({ member }: { member: Member }) {
  return (
    <Card>
      <CardBody className="flex h-full flex-col">
        <div className="flex items-center gap-4">
          <MemberAvatar name={member.full_name} seed={member.id} size="lg" />
          <div className="min-w-0">
            <p className="truncate text-lg font-semibold text-slate-900">{member.full_name}</p>
            <div className="mt-1.5">
              <CoverageBadge state={member.current_policy?.state ?? null} />
            </div>
          </div>
        </div>
        <dl className="mt-6 space-y-4 text-sm">
          <Fact icon={IdCard} label="Member number" value={member.member_number} />
          <Fact icon={Cake} label="Date of birth" value={formatDate(member.date_of_birth)} />
          <Fact icon={Mail} label="Email" value={member.email ?? 'Not provided'} />
        </dl>
      </CardBody>
    </Card>
  )
}

/**
 * The policy covering today: dates, limit, and what remains of the benefit.
 */
function CoverageCard({ member }: { member: Member }) {
  const { money } = useFormatters()
  const policy = member.current_policy

  if (!policy) {
    return (
      <Card className="xl:col-span-2">
        <CardHeader
          icon={<ShieldOff className="h-5 w-5" aria-hidden="true" />}
          title="Current coverage"
          description="The policy that covers today."
        />
        <CardBody>
          <Alert tone="warning" title="This member has no active coverage">
            No policy covers today's date. A claim can still be submitted for a treatment date that falls inside one of
            the earlier coverage periods listed below.
          </Alert>
        </CardBody>
      </Card>
    )
  }

  return (
    <Card className="xl:col-span-2">
      <CardHeader
        icon={<ShieldCheck className="h-5 w-5" aria-hidden="true" />}
        title="Current coverage"
        description={`Policy ${policy.policy_number}`}
        action={<CoverageBadge state={policy.state} />}
      />
      <CardBody>
        <BenefitProgress policy={policy} variant="full" />
        <dl className="mt-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
          <Figure
            icon={CalendarRange}
            label="Coverage period"
            value={formatPeriod(policy.coverage_start, policy.coverage_end)}
            hint="Both dates are covered"
          />
          <Figure icon={CircleDollarSign} label="Annual limit" value={money(policy.annual_limit)} />
          <Figure
            icon={ShieldCheck}
            label="Approved claims"
            value={money(policy.approved_total)}
            hint="Reduces the remaining benefit"
          />
          <Figure
            icon={Hourglass}
            label="Pending claims"
            value={money(policy.pending_total)}
            hint="Does not reduce it until approved"
          />
        </dl>
      </CardBody>
    </Card>
  )
}

/**
 * The member's claims across all of their policies, newest first.
 */
function ClaimsHistory({ member }: { member: Member }) {
  const [page, setPage] = useState(1)
  const { data, isPending, isError, error, refetch, isPlaceholderData } = useClaims({
    member_id: member.id,
    page,
    per_page: HISTORY_PAGE_SIZE,
  })

  return (
    <Card className="mt-6">
      <CardHeader
        icon={<ClipboardList className="h-5 w-5" aria-hidden="true" />}
        title="Claims history"
        description="Every claim submitted for this member, newest first."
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
        <ErrorState error={error} subject="the claims history" onRetry={() => void refetch()} />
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
                description={`${member.full_name} has not had any claims submitted. Claims appear here as soon as they are recorded.`}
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

/**
 * One labelled fact with an icon, in a vertical list.
 */
function Fact({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: string }) {
  return (
    <div className="flex items-start gap-3">
      <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-sunken text-slate-500">
        <Icon className="h-4 w-4" aria-hidden="true" />
      </span>
      <div className="min-w-0">
        <dt className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</dt>
        <dd className="tabular mt-0.5 truncate font-medium text-slate-900">{value}</dd>
      </div>
    </div>
  )
}

/**
 * One labelled figure in a tinted tile.
 */
function Figure({ icon: Icon, label, value, hint }: { icon: LucideIcon; label: string; value: string; hint?: string }) {
  return (
    <div className="rounded-xl bg-surface-muted p-4">
      <dt className="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-slate-500">
        <Icon className="h-3.5 w-3.5" aria-hidden="true" />
        {label}
      </dt>
      <dd className="tabular mt-1.5 text-sm font-semibold text-slate-900">{value}</dd>
      {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
    </div>
  )
}

/**
 * Placeholder with the layout of the member page, shown while it loads.
 */
function MemberDetailSkeleton() {
  return (
    <LoadingRegion label="Loading member">
      <div className="mb-8 space-y-3">
        <Skeleton className="h-4 w-28" />
        <Skeleton className="h-8 w-64" />
        <Skeleton className="h-4 w-40" />
      </div>
      <div className="grid gap-6 xl:grid-cols-3">
        <Card className="p-6">
          <div className="flex items-center gap-4">
            <Skeleton className="h-16 w-16 rounded-full" />
            <div className="space-y-2">
              <Skeleton className="h-5 w-40" />
              <Skeleton className="h-6 w-28 rounded-full" />
            </div>
          </div>
          <div className="mt-6 space-y-4">
            <Skeleton className="h-9 w-full" />
            <Skeleton className="h-9 w-full" />
            <Skeleton className="h-9 w-full" />
          </div>
        </Card>
        <Card className="p-6 xl:col-span-2">
          <Skeleton className="h-5 w-40" />
          <Skeleton className="mt-6 h-9 w-56" />
          <Skeleton className="mt-4 h-2.5 w-full rounded-full" />
          <div className="mt-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            {Array.from({ length: 4 }, (_, index) => (
              <Skeleton key={index} className="h-20 w-full rounded-xl" />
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
