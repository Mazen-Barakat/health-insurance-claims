import { Link } from 'react-router-dom'
import { ShieldOff, UserRound } from 'lucide-react'
import { BenefitProgress } from '@/components/members/BenefitProgress'
import { CoverageBadge } from '@/components/members/CoverageBadge'
import { MemberAvatar } from '@/components/members/MemberAvatar'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { useFormatters } from '@/hooks/useSettings'
import type { Member, PolicyCoverage } from '@/types/api'
import { formatPeriod } from '@/utils/format'

export interface CoverageSummaryProps {
  /** The selected member, or undefined before one is chosen. */
  member: Member | undefined
  /**
   * The policy the claim will draw on: the one covering the treatment date
   * when a date is entered, otherwise the member's current policy.
   */
  policy: PolicyCoverage | undefined
}

/**
 * Side panel of the submission form: the selected member's coverage and the
 * benefit still available on the policy the claim will draw on.
 */
export function CoverageSummary({ member, policy }: CoverageSummaryProps) {
  const { money } = useFormatters()

  if (!member) {
    return (
      <Card>
        <CardBody className="flex flex-col items-center py-10 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <UserRound className="h-6 w-6" aria-hidden="true" />
          </span>
          <p className="mt-4 text-sm font-semibold text-slate-900">Select a member</p>
          <p className="mt-1 max-w-xs text-sm text-slate-500">
            Their coverage dates and remaining benefit will appear here, so you can check the claim before submitting.
          </p>
        </CardBody>
      </Card>
    )
  }

  return (
    <Card>
      <CardHeader
        title="Coverage"
        description={policy ? `Policy ${policy.policy_number}` : 'No policy for the chosen date'}
        action={<CoverageBadge state={policy?.state ?? member.current_policy?.state ?? null} />}
      />
      <CardBody className="space-y-5">
        <Link
          to={`/members/${member.id}`}
          className="flex items-center gap-3 rounded-xl p-1 transition-colors hover:bg-surface-muted"
        >
          <MemberAvatar name={member.full_name} seed={member.id} />
          <div className="min-w-0">
            <p className="truncate font-semibold text-slate-900">{member.full_name}</p>
            <p className="tabular text-sm text-slate-500">{member.member_number}</p>
          </div>
        </Link>

        {policy ? (
          <>
            <dl className="grid grid-cols-2 gap-4 text-sm">
              <div className="col-span-2">
                <dt className="text-slate-500">Coverage period</dt>
                <dd className="tabular mt-0.5 font-medium text-slate-900">
                  {formatPeriod(policy.coverage_start, policy.coverage_end)}
                </dd>
              </div>
              <div>
                <dt className="text-slate-500">Annual limit</dt>
                <dd className="tabular mt-0.5 font-medium text-slate-900">{money(policy.annual_limit)}</dd>
              </div>
              <div>
                <dt className="text-slate-500">Pending claims</dt>
                <dd className="tabular mt-0.5 font-medium text-slate-900">{money(policy.pending_total)}</dd>
              </div>
            </dl>
            <div className="rounded-xl bg-surface-muted p-4">
              <BenefitProgress policy={policy} />
            </div>
          </>
        ) : (
          <div className="flex gap-3 rounded-xl border border-dashed border-slate-200 bg-surface-muted p-4 text-sm text-slate-600">
            <ShieldOff className="h-5 w-5 shrink-0 text-slate-400" aria-hidden="true" />
            <div>
              <p className="font-medium text-slate-800">No coverage for this date</p>
              <p className="mt-1">
                {member.policies.length === 0
                  ? 'This member has no policy, so no claim can be submitted.'
                  : `Covered periods: ${member.policies
                      .map((item) => formatPeriod(item.coverage_start, item.coverage_end))
                      .join('; ')}.`}
              </p>
            </div>
          </div>
        )}
      </CardBody>
    </Card>
  )
}
