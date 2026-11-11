import { describe, expect, it } from 'vitest'
import { MAX_REASON_LENGTH, rejectClaimSchema } from '@/schemas/rejectClaim'

/** The first validation message, or undefined when the reason is valid. */
function errorFor(reason: string): string | undefined {
  const result = rejectClaimSchema.safeParse({ reason })

  return result.success ? undefined : result.error.issues[0]?.message
}

describe('rejectClaimSchema', () => {
  it('requires a reason, counting blank text as missing', () => {
    expect(errorFor('')).toBe('Please give a reason for rejecting this claim.')
    expect(errorFor('    ')).toBe('Please give a reason for rejecting this claim.')
  })

  it('needs at least five characters after trimming', () => {
    expect(errorFor('  No  ')).toBe('The reason must be at least 5 characters.')
    expect(errorFor('Duplicate')).toBeUndefined()
  })

  it('accepts up to the API maximum', () => {
    expect(errorFor('a'.repeat(MAX_REASON_LENGTH))).toBeUndefined()
    expect(errorFor('a'.repeat(MAX_REASON_LENGTH + 1))).toBe('The reason cannot be longer than 1000 characters.')
  })
})
