import { CoverageBadge } from '@/components/members/CoverageBadge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { useFormatters } from '@/hooks/useSettings'
import type { PolicyCoverage } from '@/types/api'
import { formatPeriod } from '@/utils/format'

export interface PoliciesTableProps {
  /** Policies to list, newest first. */
  policies: PolicyCoverage[]
}

/**
 * Every policy a member holds, each with its own limit and usage.
 * Each policy is a separate benefit pool for its coverage period.
 */
export function PoliciesTable({ policies }: PoliciesTableProps) {
  const { money } = useFormatters()

  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[40rem] text-left text-sm">
        <caption className="sr-only">Policies with coverage period, annual limit and benefit usage</caption>
        <thead>
          <tr className="border-b border-slate-200 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500">
            <th scope="col" className="px-6 py-3.5">
              Policy
            </th>
            <th scope="col" className="px-6 py-3.5">
              Coverage period
            </th>
            <th scope="col" className="px-6 py-3.5 text-right">
              Annual limit
            </th>
            <th scope="col" className="px-6 py-3.5 text-right">
              Approved
            </th>
            <th scope="col" className="px-6 py-3.5 text-right">
              Remaining
            </th>
            <th scope="col" className="w-36 px-6 py-3.5">
              Used
            </th>
          </tr>
        </thead>
        <tbody>
          {policies.map((policy) => (
            <tr key={policy.id} className="border-b border-slate-100 last:border-0">
              <td className="px-6 py-4">
                <p className="tabular font-medium text-slate-900">{policy.policy_number}</p>
                <div className="mt-1.5">
                  <CoverageBadge state={policy.state} />
                </div>
              </td>
              <td className="tabular whitespace-nowrap px-6 py-4 text-slate-700">
                {formatPeriod(policy.coverage_start, policy.coverage_end)}
              </td>
              <td className="tabular whitespace-nowrap px-6 py-4 text-right text-slate-700">
                {money(policy.annual_limit)}
              </td>
              <td className="tabular whitespace-nowrap px-6 py-4 text-right text-slate-700">
                {money(policy.approved_total)}
              </td>
              <td className="tabular whitespace-nowrap px-6 py-4 text-right font-semibold text-slate-900">
                {money(policy.remaining_benefit)}
              </td>
              <td className="px-6 py-4">
                <div className="flex items-center gap-2.5">
                  <ProgressBar
                    size="sm"
                    value={policy.used_percentage}
                    tone={policy.used_percentage >= 90 ? 'danger' : policy.used_percentage >= 70 ? 'warning' : 'brand'}
                    label={`Annual limit used for policy ${policy.policy_number}`}
                    valueText={`${Math.round(policy.used_percentage)}% used`}
                  />
                  <span className="tabular w-9 shrink-0 text-right text-xs text-slate-500">
                    {Math.round(policy.used_percentage)}%
                  </span>
                </div>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
