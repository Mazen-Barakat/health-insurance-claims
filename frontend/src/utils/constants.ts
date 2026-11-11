import type { ClaimStatus } from '@/types/api'

/**
 * Settings assumed until the API has answered, matching the backend defaults.
 */
export const DEFAULT_SETTINGS = {
  currency: 'EGP',
  timezone: 'Africa/Cairo',
} as const

/** Claim statuses in the order they are offered as filters. */
export const CLAIM_STATUSES: ClaimStatus[] = ['pending', 'approved', 'rejected']

/** Display labels for claim statuses. */
export const STATUS_LABELS: Record<ClaimStatus, string> = {
  pending: 'Pending',
  approved: 'Approved',
  rejected: 'Rejected',
}

/** Page sizes offered on the claims list. */
export const PAGE_SIZES = [10, 25, 50] as const

/**
 * Share of the remaining benefit at which the submission form starts
 * warning that a claim is close to the limit.
 */
export const NEAR_LIMIT_THRESHOLD = 0.8

/**
 * Stock photography (Unsplash) used for visual context.
 * Each image sits on a brand-coloured background, so the layout still
 * looks intentional if an image cannot be loaded.
 */
export const IMAGES = {
  hero: 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=1600&q=70',
  corridor: 'https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1200&q=70',
  stethoscope: 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?auto=format&fit=crop&w=900&q=70',
  desk: 'https://images.unsplash.com/photo-1551076805-e1869033e561?auto=format&fit=crop&w=900&q=70',
} as const
