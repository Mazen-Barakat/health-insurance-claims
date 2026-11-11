import { ProgressBar, type ProgressTone } from '@/components/ui/ProgressBar'
import { useFormatters } from '@/hooks/useSettings'
import type { PolicyCoverage } from '@/types/api'
import { cn } from '@/utils/cn'

/**
 * Colour for a usage level: calm until most of the limit is used.
 */
function toneFor(usedPercentage: number): ProgressTone {
  if (usedPercentage >= 90) {
    return 'danger'
  }

  return usedPercentage >= 70 ? 'warning' : 'brand'
}

export interface BenefitProgressProps {
  /** The policy whose benefit usage is shown. */
  policy: Pick<PolicyCoverage, 'annual_limit' | 'approved_total' | 'remaining_benefit' | 'used_percentage'>
  /** "compact" for cards and tables, "full" for the member page. */
  variant?: 'compact' | 'full'
  className?: string
}

/**
 * Remaining benefit as a figure and a bar: how much of the annual limit
 * approved claims have used, and how much is left.
 */
export function BenefitProgress({ policy, variant = 'compact', className }: BenefitProgressProps) {
  const { money } = useFormatters()
  const used = Math.round(policy.used_percentage)
  const valueText = `${money(policy.approved_total)} of ${money(policy.annual_limit)} used, ${money(policy.remaining_benefit)} remaining`

  if (variant === 'full') {
    return (
      <div className={className}>
        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
          <div>
            <p className="text-sm font-medium text-slate-500">Remaining benefit</p>
            <p className="tabular mt-1 text-3xl font-bold tracking-tight text-slate-900">
              {money(policy.remaining_benefit)}
            </p>
          </div>
          <p className="tabular text-sm text-slate-500">
            <span className="font-semibold text-slate-700">{used}%</span> of {money(policy.annual_limit)} used
          </p>
        </div>
        <ProgressBar
          className="mt-4"
          value={policy.used_percentage}
          tone={toneFor(policy.used_percentage)}
          label="Annual limit used"
          valueText={valueText}
        />
      </div>
    )
  }

  return (
    <div className={cn('space-y-2', className)}>
      <div className="flex items-baseline justify-between gap-3 text-sm">
        <span className="text-slate-500">Remaining</span>
        <span className="tabular font-semibold text-slate-900">{money(policy.remaining_benefit)}</span>
      </div>
      <ProgressBar
        size="sm"
        value={policy.used_percentage}
        tone={toneFor(policy.used_percentage)}
        label="Annual limit used"
        valueText={valueText}
      />
      <p className="tabular text-xs text-slate-500">
        {used}% of {money(policy.annual_limit)} used
      </p>
    </div>
  )
}
