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
 * Every policy a member holds, each with its own limit and usage. Each
 * policy is a separate benefit pool for its coverage period.
 *
 * Built to fit its card at any width: the coverage period sits under the
 * policy number, and usage sits under the remaining benefit.
 */
export function PoliciesTable({ policies }: PoliciesTableProps) {
  const { money } = useFormatters()

  return (
    <table className="w-full text-left text-sm">
      <caption className="sr-only">Policies with coverage period, annual limit and benefit usage</caption>
      <thead>
        <tr className="border-b border-ink-200 bg-ink-50 text-xs font-semibold uppercase tracking-wide text-ink-500">
          <th scope="col" className="py-3 pl-5 pr-3 lg:pl-6">
            Policy
          </th>
          <th scope="col" className="px-3 py-3 text-right">
            Annual limit
          </th>
          <th scope="col" className="hidden px-3 py-3 text-right sm:table-cell">
            Approved
          </th>
          <th scope="col" className="py-3 pl-3 pr-5 text-right lg:pr-6">
            Remaining
          </th>
        </tr>
      </thead>
      <tbody>
        {policies.map((policy) => {
          const used = Math.round(policy.used_percentage)

          return (
            <tr key={policy.id} className="border-b border-ink-100 last:border-0">
              <td className="py-3.5 pl-5 pr-3 lg:pl-6">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-semibold text-ink-900">{policy.policy_number}</span>
                  <CoverageBadge state={policy.state} />
                </div>
                <p className="tabular mt-1 text-xs text-ink-500">
                  {formatPeriod(policy.coverage_start, policy.coverage_end)}
                </p>
              </td>
              <td className="tabular whitespace-nowrap px-3 py-3.5 text-right text-ink-700">
                {money(policy.annual_limit)}
              </td>
              <td className="tabular hidden whitespace-nowrap px-3 py-3.5 text-right text-ink-700 sm:table-cell">
                {money(policy.approved_total)}
              </td>
              <td className="py-3.5 pl-3 pr-5 text-right lg:pr-6">
                <p className="tabular whitespace-nowrap font-bold text-ink-900">{money(policy.remaining_benefit)}</p>
                <div className="mt-1.5 flex items-center justify-end gap-2">
                  <ProgressBar
                    size="sm"
                    className="w-20"
                    value={policy.used_percentage}
                    tone={used >= 90 ? 'danger' : used >= 70 ? 'warning' : 'brand'}
                    label={`Annual limit used for policy ${policy.policy_number}`}
                    valueText={`${used}% used`}
                  />
                  <span className="tabular w-9 text-xs text-ink-500">{used}%</span>
                </div>
              </td>
            </tr>
          )
        })}
      </tbody>
    </table>
  )
}
