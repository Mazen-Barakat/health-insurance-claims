import { BenefitProgress } from '@/components/members/BenefitProgress'
import { CoverageBadge } from '@/components/members/CoverageBadge'
import { Alert } from '@/components/ui/Alert'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { InfoItem } from '@/components/ui/InfoItem'
import { useFormatters } from '@/hooks/useSettings'
import type { Member } from '@/types/api'
import { formatPeriod } from '@/utils/format'

/**
 * The policy covering today: how much benefit is left, the coverage dates
 * and limit, and what approved and pending claims add up to.
 */
export function MemberCoverageCard({ member }: { member: Member }) {
  const { money } = useFormatters()
  const policy = member.current_policy

  if (!policy) {
    return (
      <Card>
        <CardHeader title="Coverage" />
        <CardBody>
          <Alert tone="warning" title="Not covered today">
            No policy covers today's date. A claim can still be submitted for treatment that took place during an
            earlier coverage period.
          </Alert>
        </CardBody>
      </Card>
    )
  }

  return (
    <Card>
      <CardHeader
        title="Coverage"
        description={`Policy ${policy.policy_number}`}
        action={<CoverageBadge state={policy.state} />}
      />
      <CardBody className="space-y-6">
        <BenefitProgress policy={policy} variant="full" />
        <dl className="grid gap-x-6 gap-y-5 border-t border-ink-100 pt-5 sm:grid-cols-2">
          <InfoItem label="Coverage period" hint="Both dates are included">
            <span className="tabular">{formatPeriod(policy.coverage_start, policy.coverage_end)}</span>
          </InfoItem>
          <InfoItem label="Annual limit">
            <span className="tabular">{money(policy.annual_limit)}</span>
          </InfoItem>
          <InfoItem label="Approved claims" hint="Taken off the remaining benefit">
            <span className="tabular">{money(policy.approved_total)}</span>
          </InfoItem>
          <InfoItem label="Pending claims" hint="Not taken off until approved">
            <span className="tabular">{money(policy.pending_total)}</span>
          </InfoItem>
        </dl>
      </CardBody>
    </Card>
  )
}
