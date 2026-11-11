import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { InfoItem } from '@/components/ui/InfoItem'
import type { Member } from '@/types/api'
import { formatDate } from '@/utils/format'

/**
 * The member's personal details. The name is already the page title, so it
 * is not repeated here.
 */
export function MemberDetailsCard({ member }: { member: Member }) {
  return (
    <Card>
      <CardHeader title="Member details" />
      <CardBody>
        <dl className="space-y-4">
          <InfoItem label="Member number">{member.member_number}</InfoItem>
          <InfoItem label="Date of birth">
            <span className="tabular">{formatDate(member.date_of_birth)}</span>
          </InfoItem>
          <InfoItem label="Email">
            {member.email ? (
              <a href={`mailto:${member.email}`} className="break-all rounded-sm text-brand-700 hover:underline">
                {member.email}
              </a>
            ) : (
              'Not provided'
            )}
          </InfoItem>
        </dl>
      </CardBody>
    </Card>
  )
}
