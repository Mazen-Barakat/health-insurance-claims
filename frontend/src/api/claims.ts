import { http } from '@/api/client'
import type {
  Claim,
  ClaimDetail,
  ClaimListParams,
  HealthcareProvider,
  Paginated,
  SubmitClaimPayload,
} from '@/types/api'

/**
 * Drop empty values so the query string only carries real filters.
 */
function cleanParams(params: ClaimListParams): Record<string, string | number> {
  return Object.fromEntries(
    Object.entries(params).filter(([, value]) => value !== undefined && value !== ''),
  ) as Record<string, string | number>
}

/**
 * Fetch one page of claims matching the filters.
 */
export async function fetchClaims(params: ClaimListParams): Promise<Paginated<Claim>> {
  const { data } = await http.get<Paginated<Claim>>('/claims', { params: cleanParams(params) })

  return data
}

/**
 * Fetch one claim with the decisions currently available to a reviewer.
 */
export async function fetchClaim(claimId: number): Promise<ClaimDetail> {
  const { data } = await http.get<{ data: ClaimDetail }>(`/claims/${claimId}`)

  return data.data
}

/**
 * Submit a new claim. The server always stores it as pending.
 */
export async function submitClaim(payload: SubmitClaimPayload): Promise<Claim> {
  const { data } = await http.post<{ data: Claim }>('/claims', payload)

  return data.data
}

/**
 * Existing claims that look like the claim about to be submitted (same
 * member, provider, treatment date and amount). Informational only.
 */
export async function fetchPossibleDuplicates(payload: SubmitClaimPayload): Promise<Claim[]> {
  const { data } = await http.get<{ data: Claim[] }>('/claims/possible-duplicates', { params: payload })

  return data.data
}

/**
 * Approve a pending claim. Fails with code "insufficient_benefit" when the
 * remaining benefit does not cover it, or "claim_already_decided".
 */
export async function approveClaim(claimId: number): Promise<ClaimDetail> {
  const { data } = await http.post<{ data: ClaimDetail }>(`/claims/${claimId}/approve`)

  return data.data
}

/**
 * Reject a pending claim with a reason.
 */
export async function rejectClaim(claimId: number, reason: string): Promise<ClaimDetail> {
  const { data } = await http.post<{ data: ClaimDetail }>(`/claims/${claimId}/reject`, { reason })

  return data.data
}

/**
 * Download every claim matching the filters as a CSV file.
 * Paging parameters are ignored: the export always contains all matches.
 */
export async function exportClaims(params: ClaimListParams): Promise<{ blob: Blob; filename: string }> {
  const filters = cleanParams({ ...params, page: undefined, per_page: undefined })
  const response = await http.get<Blob>('/claims/export', { params: filters, responseType: 'blob' })

  const disposition = String(response.headers['content-disposition'] ?? '')
  const filename = /filename="?([^";]+)"?/.exec(disposition)?.[1] ?? 'claims.csv'

  return { blob: response.data, filename }
}

/**
 * Fetch the healthcare providers already known to the system.
 */
export async function fetchProviders(): Promise<HealthcareProvider[]> {
  const { data } = await http.get<{ data: HealthcareProvider[] }>('/providers')

  return data.data
}
