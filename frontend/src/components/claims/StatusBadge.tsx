import { CheckCircle2, Clock, XCircle, type LucideIcon } from 'lucide-react'
import { Badge, type BadgeTone } from '@/components/ui/Badge'
import type { ClaimStatus } from '@/types/api'
import { STATUS_LABELS } from '@/utils/constants'

const STATUSES: Record<ClaimStatus, { tone: BadgeTone; Icon: LucideIcon }> = {
  pending: { tone: 'warning', Icon: Clock },
  approved: { tone: 'success', Icon: CheckCircle2 },
  rejected: { tone: 'danger', Icon: XCircle },
}

export interface StatusBadgeProps {
  /** The claim status to show. */
  status: ClaimStatus
}

/**
 * A claim's status as a coloured pill: amber pending, green approved,
 * red rejected. Each status also has its own icon and label, so it is
 * distinguishable without relying on colour.
 */
export function StatusBadge({ status }: StatusBadgeProps) {
  const { tone, Icon } = STATUSES[status]

  return (
    <Badge tone={tone} icon={<Icon className="h-3.5 w-3.5" aria-hidden="true" />}>
      {STATUS_LABELS[status]}
    </Badge>
  )
}
