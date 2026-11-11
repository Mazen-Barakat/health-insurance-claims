import { Link } from 'react-router-dom'
import { Card, CardBody } from '@/components/ui/Card'
import { InfoItem } from '@/components/ui/InfoItem'
import { useFormatters } from '@/hooks/useSettings'
import type { Claim } from '@/types/api'
import { formatDate, formatPeriod } from '@/utils/format'

/**
 * What is being claimed: the amount, who for, where the treatment happened,
 * when, and which policy pays for it.
 */
export function ClaimSummaryCard({ claim }: { claim: Claim }) {
  const { money, dateTime } = useFormatters()

  return (
    <Card>
      <CardBody className="space-y-6">
        <div>
          <p className="text-sm text-ink-500">Amount requested</p>
          <p className="tabular mt-1 text-3xl font-bold tracking-tight text-ink-900">{money(claim.amount)}</p>
          <p className="tabular mt-1 text-sm text-ink-500">Submitted {dateTime(claim.submitted_at)}</p>
        </div>

        <dl className="grid gap-x-6 gap-y-5 border-t border-ink-100 pt-5 sm:grid-cols-2">
          <InfoItem label="Member" hint={claim.member.member_number}>
            <Link to={`/members/${claim.member.id}`} className="rounded-sm text-brand-700 hover:underline">
              {claim.member.full_name}
            </Link>
          </InfoItem>
          <InfoItem label="Healthcare provider">{claim.provider.name}</InfoItem>
          <InfoItem label="Treatment date">
            <span className="tabular">{formatDate(claim.treatment_date)}</span>
          </InfoItem>
          <InfoItem label="Policy" hint={formatPeriod(claim.policy.coverage_start, claim.policy.coverage_end)}>
            {claim.policy.policy_number}
          </InfoItem>
        </dl>
      </CardBody>
    </Card>
  )
}
