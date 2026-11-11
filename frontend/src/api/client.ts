import axios, { AxiosError } from 'axios'
import type { ApiErrorBody } from '@/types/api'

/**
 * A failed API request, normalised from the server's error envelope.
 *
 * `code` is stable and safe to branch on ("insufficient_benefit",
 * "claim_already_decided", "validation_failed", ...). `message` is written
 * for the operations team and can be shown as is.
 */
export class ApiError extends Error {
  /** HTTP status, or 0 when no response was received. */
  readonly status: number
  /** Machine-readable error code. */
  readonly code: string
  /** Messages keyed by the form field they belong to. */
  readonly fieldErrors: Record<string, string[]>
  /** Structured facts about a business rule violation. */
  readonly details: Record<string, unknown>

  constructor(status: number, body: ApiErrorBody) {
    super(body.message)
    this.name = 'ApiError'
    this.status = status
    this.code = body.code
    this.fieldErrors = body.errors ?? {}
    this.details = body.details ?? {}
  }
}

/**
 * Narrow an unknown thrown value to an ApiError.
 */
export function isApiError(error: unknown): error is ApiError {
  return error instanceof ApiError
}

/**
 * A message suitable for showing to the user, whatever was thrown.
 */
export function errorMessage(error: unknown): string {
  return isApiError(error) ? error.message : 'Something went wrong. Please try again.'
}

/**
 * Axios instance for the versioned API. Requests go to the same origin and
 * are proxied to the backend, so no CORS configuration is needed.
 */
export const http = axios.create({
  baseURL: '/api/v1',
  timeout: 20_000,
  headers: { Accept: 'application/json' },
})

http.interceptors.response.use(
  (response) => response,
  (error: AxiosError<ApiErrorBody>) => {
    const response = error.response

    if (response?.data && typeof response.data === 'object' && 'code' in response.data) {
      return Promise.reject(new ApiError(response.status, response.data))
    }

    return Promise.reject(
      new ApiError(response?.status ?? 0, {
        code: response ? 'http_error' : 'network_error',
        message: response
          ? 'The server could not process the request. Please try again.'
          : 'Cannot reach the server. Check your connection and try again.',
      }),
    )
  },
)
