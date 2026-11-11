import { Link } from 'react-router-dom'
import { ArrowRight, CalendarRange, ShieldOff } from 'lucide-react'
import { BenefitProgress } from '@/components/members/BenefitProgress'
import { CoverageBadge } from '@/components/members/CoverageBadge'
import { MemberAvatar } from '@/components/members/MemberAvatar'
import { Card } from '@/components/ui/Card'
import { Skeleton } from '@/components/ui/Skeleton'
import { useFormatters } from '@/hooks/useSettings'
import type { Member } from '@/types/api'
import { formatPeriod } from '@/utils/format'

export interface MemberCardProps {
  /** The member to summarise. */
  member: Member
}

/**
 * A member at a glance: identity, coverage dates, annual limit and remaining
 * benefit. The whole card links to the member's page.
 */
export function MemberCard({ member }: MemberCardProps) {
  const { money } = useFormatters()
  const policy = member.current_policy

  return (
    <Card interactive className="group relative flex h-full flex-col">
      <div className="flex items-start gap-3.5 p-6 pb-4">
        <MemberAvatar name={member.full_name} seed={member.id} />
        <div className="min-w-0 flex-1">
          <h2 className="truncate text-base font-semibold text-slate-900">
            <Link to={`/members/${member.id}`} className="rounded-sm after:absolute after:inset-0 after:rounded-2xl">
              {member.full_name}
            </Link>
          </h2>
          <p className="tabular mt-0.5 text-sm text-slate-500">{member.member_number}</p>
        </div>
        <ArrowRight
          className="mt-1 h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600"
          aria-hidden="true"
        />
      </div>

      <div className="px-6">
        <CoverageBadge state={policy?.state ?? null} />
      </div>

      {policy ? (
        <div className="mt-4 flex flex-1 flex-col justify-end gap-4 px-6 pb-6">
          <dl className="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <div className="col-span-2">
              <dt className="flex items-center gap-1.5 text-slate-500">
                <CalendarRange className="h-3.5 w-3.5" aria-hidden="true" />
                Coverage period
              </dt>
              <dd className="tabular mt-0.5 font-medium text-slate-800">
                {formatPeriod(policy.coverage_start, policy.coverage_end)}
              </dd>
            </div>
            <div className="col-span-2">
              <dt className="text-slate-500">Annual limit</dt>
              <dd className="tabular mt-0.5 font-medium text-slate-800">{money(policy.annual_limit)}</dd>
            </div>
          </dl>
          <div className="rounded-xl bg-surface-muted p-4">
            <BenefitProgress policy={policy} />
          </div>
        </div>
      ) : (
        <div className="mx-6 mb-6 mt-4 flex flex-1 items-center gap-3 rounded-xl border border-dashed border-slate-200 bg-surface-muted p-4 text-sm text-slate-500">
          <ShieldOff className="h-5 w-5 shrink-0 text-slate-400" aria-hidden="true" />
          No policy covers today. Claims can only be submitted for treatment dates inside an earlier coverage period.
        </div>
      )}
    </Card>
  )
}

/**
 * Placeholder with the shape of a member card, shown while members load.
 */
export function MemberCardSkeleton() {
  return (
    <Card className="p-6">
      <div className="flex items-start gap-3.5">
        <Skeleton className="h-11 w-11 rounded-full" />
        <div className="flex-1 space-y-2">
          <Skeleton className="h-4 w-36" />
          <Skeleton className="h-3.5 w-24" />
        </div>
      </div>
      <Skeleton className="mt-5 h-6 w-32 rounded-full" />
      <div className="mt-5 space-y-3">
        <Skeleton className="h-3.5 w-28" />
        <Skeleton className="h-4 w-48" />
        <Skeleton className="h-3.5 w-24" />
        <Skeleton className="h-4 w-32" />
      </div>
      <Skeleton className="mt-5 h-24 w-full rounded-xl" />
    </Card>
  )
}
