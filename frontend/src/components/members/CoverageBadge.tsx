import { Badge, type BadgeTone } from '@/components/ui/Badge'
import type { CoverageState } from '@/types/api'

const STATES: Record<CoverageState, { label: string; tone: BadgeTone }> = {
  active: { label: 'Active coverage', tone: 'success' },
  expired: { label: 'Expired', tone: 'neutral' },
  upcoming: { label: 'Upcoming', tone: 'info' },
}

export interface CoverageBadgeProps {
  /** Coverage state of a policy, or null when the member has no policy covering today. */
  state: CoverageState | null
}

/**
 * States whether a policy, or a member, is covered today.
 */
export function CoverageBadge({ state }: CoverageBadgeProps) {
  if (state === null) {
    return (
      <Badge tone="warning" dot>
        No active coverage
      </Badge>
    )
  }

  const { label, tone } = STATES[state]

  return (
    <Badge tone={tone} dot>
      {label}
    </Badge>
  )
}
