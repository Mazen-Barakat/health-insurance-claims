import { z } from 'zod'

/** Longest rejection reason the API accepts. */
export const MAX_REASON_LENGTH = 1000

/**
 * Validation for the rejection dialog. Mirrors the API: a reason is required
 * and must be 5 to 1,000 characters once surrounding spaces are removed.
 */
export const rejectClaimSchema = z.object({
  reason: z
    .string()
    .trim()
    .min(1, 'Please give a reason for rejecting this claim.')
    .min(5, 'The reason must be at least 5 characters.')
    .max(MAX_REASON_LENGTH, `The reason cannot be longer than ${MAX_REASON_LENGTH} characters.`),
})

/** Values held by the rejection dialog. */
export type RejectClaimValues = z.infer<typeof rejectClaimSchema>

/** Reasons that cover the most common rejections, offered as shortcuts. */
export const SUGGESTED_REJECTION_REASONS = [
  'The requested amount is more than the benefit left on the policy.',
  'The treatment is not covered by the policy.',
  'This claim duplicates one that was already submitted.',
] as const
