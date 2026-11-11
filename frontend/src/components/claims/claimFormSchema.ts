import { z } from 'zod'
import type { PolicyCoverage } from '@/types/api'
import { compareAmounts, MAX_AMOUNT, toCents } from '@/utils/money'
import { NEAR_LIMIT_THRESHOLD } from '@/utils/constants'

/** A calendar day in the form the API expects. */
const DAY_PATTERN = /^\d{4}-\d{2}-\d{2}$/

/**
 * Whether the text is a real calendar day ("2026-02-30" is not).
 */
export function isRealDay(value: string): boolean {
  if (!DAY_PATTERN.test(value)) {
    return false
  }

  const [year, month, day] = value.split('-').map(Number)
  const date = new Date(Date.UTC(year, month - 1, day))

  return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day
}

/**
 * Validation for the claim submission form. It mirrors the server's rules
 * so mistakes are caught as the user types; the server re-checks everything
 * and remains the authority.
 *
 * @param today The business date: the latest valid treatment date.
 */
export function claimFormSchema(today: string) {
  return z.object({
    member_id: z.string().min(1, 'Please select a member.'),
    provider_name: z
      .string()
      .trim()
      .min(1, 'Please enter the healthcare provider.')
      .min(2, 'The healthcare provider must be at least 2 characters.')
      .max(255, 'The healthcare provider cannot be longer than 255 characters.'),
    treatment_date: z
      .string()
      .min(1, 'Please enter the treatment date.')
      .refine(isRealDay, 'The treatment date must be a valid date.')
      .refine((value) => !isRealDay(value) || value <= today, 'The treatment date cannot be in the future.'),
    amount: z
      .string()
      .trim()
      .min(1, 'Please enter the requested amount.')
      .refine((value) => /^-?\d+(\.\d+)?$/.test(value), 'The amount must be a number.')
      .refine(
        (value) => !/^-?\d+\.\d{3,}$/.test(value),
        'The amount cannot have more than two decimal places.',
      )
      .refine((value) => (toCents(value) ?? 1) > 0, 'The amount must be greater than zero.')
      .refine(
        (value) => toCents(value) === null || compareAmounts(value, MAX_AMOUNT) <= 0,
        'The amount cannot exceed 9,999,999,999.99.',
      ),
  })
}

/** Values held by the claim submission form. */
export type ClaimFormValues = z.infer<ReturnType<typeof claimFormSchema>>

/**
 * The member's policy whose coverage includes the given day, both
 * boundaries included, or undefined when the day is not covered.
 */
export function policyCovering(policies: PolicyCoverage[], day: string): PolicyCoverage | undefined {
  if (!isRealDay(day)) {
    return undefined
  }

  return policies.find((policy) => policy.coverage_start <= day && day <= policy.coverage_end)
}

/** How a requested amount relates to the remaining benefit. */
export type AmountStanding = 'within' | 'near' | 'exceeds'

/**
 * Compare a requested amount with a policy's remaining benefit.
 *
 * - "exceeds": larger than the remaining benefit; the claim can be submitted
 *   but cannot be approved unless the benefit becomes sufficient.
 * - "near": uses most of what is left (at least the warning threshold).
 * - "within": comfortably covered.
 *
 * Returns null when the amount is not a valid positive number yet.
 */
export function amountStanding(amount: string, remaining: string): AmountStanding | null {
  const requested = toCents(amount)
  const available = toCents(remaining)

  if (requested === null || available === null || requested <= 0) {
    return null
  }

  if (requested > available) {
    return 'exceeds'
  }

  return requested >= available * NEAR_LIMIT_THRESHOLD ? 'near' : 'within'
}
