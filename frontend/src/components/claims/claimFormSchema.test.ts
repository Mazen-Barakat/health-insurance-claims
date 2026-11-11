import { describe, expect, it } from 'vitest'
import {
  amountStanding,
  claimFormSchema,
  isRealDay,
  policyCovering,
  type ClaimFormValues,
} from '@/components/claims/claimFormSchema'
import type { PolicyCoverage } from '@/types/api'

const TODAY = '2026-06-15'

const VALID: ClaimFormValues = {
  member_id: '1',
  provider_name: 'Cairo Medical Center',
  treatment_date: '2026-06-01',
  amount: '500.00',
}

/** The first validation message for a field, or undefined when it is valid. */
function errorFor(field: keyof ClaimFormValues, value: string): string | undefined {
  const result = claimFormSchema(TODAY).safeParse({ ...VALID, [field]: value })

  return result.success ? undefined : result.error.issues.find((issue) => issue.path[0] === field)?.message
}

describe('claimFormSchema', () => {
  it('accepts a complete, valid claim', () => {
    expect(claimFormSchema(TODAY).safeParse(VALID).success).toBe(true)
  })

  it('requires every field', () => {
    expect(errorFor('member_id', '')).toBe('Please select a member.')
    expect(errorFor('provider_name', '')).toBe('Please enter the healthcare provider.')
    expect(errorFor('treatment_date', '')).toBe('Please enter the treatment date.')
    expect(errorFor('amount', '')).toBe('Please enter the requested amount.')
  })

  it('treats blank text as missing', () => {
    expect(errorFor('provider_name', '   ')).toBe('Please enter the healthcare provider.')
    expect(errorFor('amount', '  ')).toBe('Please enter the requested amount.')
  })

  it('accepts treatment today and refuses tomorrow', () => {
    expect(errorFor('treatment_date', '2026-06-15')).toBeUndefined()
    expect(errorFor('treatment_date', '2026-06-16')).toBe('The treatment date cannot be in the future.')
  })

  it('refuses impossible dates', () => {
    expect(errorFor('treatment_date', '2026-02-30')).toBe('The treatment date must be a valid date.')
  })

  it.each([
    ['0', 'The amount must be greater than zero.'],
    ['0.00', 'The amount must be greater than zero.'],
    ['-50', 'The amount must be greater than zero.'],
    ['100.123', 'The amount cannot have more than two decimal places.'],
    ['abc', 'The amount must be a number.'],
    ['1e5', 'The amount must be a number.'],
    ['10000000000', 'The amount cannot exceed 9,999,999,999.99.'],
  ])('refuses the amount %s', (amount, message) => {
    expect(errorFor('amount', amount)).toBe(message)
  })

  it.each(['199.99', '199.9', '200', '0.01', '9999999999.99'])('accepts the amount %s', (amount) => {
    expect(errorFor('amount', amount)).toBeUndefined()
  })
})

describe('isRealDay', () => {
  it('recognises real calendar days only', () => {
    expect(isRealDay('2028-02-29')).toBe(true)
    expect(isRealDay('2026-02-29')).toBe(false)
    expect(isRealDay('2026-6-1')).toBe(false)
  })
})

describe('policyCovering', () => {
  const policy = (start: string, end: string): PolicyCoverage => ({
    id: 1,
    policy_number: 'POL-1',
    coverage_start: start,
    coverage_end: end,
    state: 'active',
    annual_limit: '10000.00',
    approved_total: '0.00',
    pending_total: '0.00',
    remaining_benefit: '10000.00',
    used_percentage: 0,
  })
  const policies = [policy('2026-01-01', '2026-12-31')]

  it('includes both boundary days', () => {
    expect(policyCovering(policies, '2026-01-01')).toBeDefined()
    expect(policyCovering(policies, '2026-12-31')).toBeDefined()
  })

  it('excludes the days just outside the period', () => {
    expect(policyCovering(policies, '2025-12-31')).toBeUndefined()
    expect(policyCovering(policies, '2027-01-01')).toBeUndefined()
  })
})

describe('amountStanding', () => {
  it('classifies an amount against the remaining benefit', () => {
    expect(amountStanding('1000.00', '4000.00')).toBe('within')
    expect(amountStanding('3200.00', '4000.00')).toBe('near')
    expect(amountStanding('4000.00', '4000.00')).toBe('near')
    expect(amountStanding('4000.01', '4000.00')).toBe('exceeds')
    expect(amountStanding('1.00', '0.00')).toBe('exceeds')
  })

  it('has no opinion on an amount that is not valid yet', () => {
    expect(amountStanding('', '4000.00')).toBeNull()
    expect(amountStanding('abc', '4000.00')).toBeNull()
    expect(amountStanding('0', '4000.00')).toBeNull()
  })
})
