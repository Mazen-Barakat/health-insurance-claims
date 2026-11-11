/**
 * Types mirroring the JSON contract of the claims API.
 *
 * Monetary values are decimal strings with two fraction digits ("1250.50").
 * They are never parsed into floats for arithmetic; see `utils/money.ts`.
 * Calendar days are "YYYY-MM-DD" strings; timestamps are ISO 8601 in UTC.
 */

/** Lifecycle state of a claim. Approved and rejected are final. */
export type ClaimStatus = 'pending' | 'approved' | 'rejected'

/** Where today falls relative to a policy's coverage period. */
export type CoverageState = 'active' | 'expired' | 'upcoming'

/** A policy with its benefit position. */
export interface PolicyCoverage {
  id: number
  policy_number: string
  coverage_start: string
  coverage_end: string
  state: CoverageState
  annual_limit: string
  approved_total: string
  pending_total: string
  /** Annual limit minus approved claims. */
  remaining_benefit: string
  /** Share of the annual limit already used, 0 to 100. */
  used_percentage: number
}

/** A member with their coverage. */
export interface Member {
  id: number
  member_number: string
  full_name: string
  date_of_birth: string
  email: string | null
  /** The policy covering today, or null when the member has no active coverage. */
  current_policy: PolicyCoverage | null
  /** Every policy of the member, newest first. */
  policies: PolicyCoverage[]
}

/** A healthcare provider known to the system. */
export interface HealthcareProvider {
  id: number
  name: string
}

/** A reimbursement claim. */
export interface Claim {
  id: number
  /** Display reference, e.g. "CLM-000042". */
  reference: string
  status: ClaimStatus
  status_label: string
  amount: string
  treatment_date: string
  rejection_reason: string | null
  submitted_at: string
  reviewed_at: string | null
  provider: HealthcareProvider
  member: {
    id: number
    member_number: string
    full_name: string
  }
  policy: {
    id: number
    policy_number: string
    coverage_start: string
    coverage_end: string
    annual_limit: string
  }
}

/** Why approval of a claim is unavailable. */
export type ApprovalBlockedCode = 'insufficient_benefit' | 'claim_already_decided'

/** Decisions currently available on a claim, with the policy's benefit position. */
export interface ClaimReviewInfo {
  can_approve: boolean
  can_reject: boolean
  approval_blocked_code: ApprovalBlockedCode | null
  approval_blocked_reason: string | null
  annual_limit: string
  approved_total: string
  remaining_benefit: string
  used_percentage: number
  /** Other claims with the same member, provider, treatment date and amount. */
  possible_duplicates: PossibleDuplicate[]
}

/** A short reference to a claim that may be the same claim entered twice. */
export interface PossibleDuplicate {
  id: number
  reference: string
  status: ClaimStatus
  submitted_at: string
}

/** A claim as shown to a reviewer. */
export interface ClaimDetail extends Claim {
  review: ClaimReviewInfo
}

/** Pagination metadata returned with list endpoints. */
export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

/** One page of a list. */
export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}

/** Count and amount of the claims in one status. */
export interface StatusTotals {
  count: number
  amount: string
}

/** Headline figures for the dashboard. */
export interface DashboardStats {
  members: {
    total: number
    with_active_coverage: number
  }
  claims: {
    total: number
    pending: StatusTotals
    approved: StatusTotals
    rejected: StatusTotals
  }
  recent_claims: Claim[]
}

/** Business settings shared by the whole UI. */
export interface Settings {
  /** ISO 4217 currency code. */
  currency: string
  /** IANA timezone the operations team works in. */
  timezone: string
  /** Today's date in that timezone: the latest valid treatment date. */
  today: string
}

/** Columns the claims list can be sorted by. */
export type ClaimSort = 'submitted_at' | 'treatment_date' | 'amount' | 'status' | 'member_number'

/** Sort direction. */
export type SortDirection = 'asc' | 'desc'

/** Query parameters of the claims list. */
export interface ClaimListParams {
  member_number?: string
  member_id?: number
  status?: ClaimStatus
  sort?: ClaimSort
  direction?: SortDirection
  page?: number
  per_page?: number
}

/** Payload for submitting a claim. */
export interface SubmitClaimPayload {
  member_id: number
  provider_name: string
  treatment_date: string
  amount: string
}

/** The error envelope every failed API request returns. */
export interface ApiErrorBody {
  message: string
  code: string
  errors?: Record<string, string[]>
  details?: Record<string, unknown>
}
