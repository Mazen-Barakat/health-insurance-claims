import { useMemo } from 'react'
import { useQuery } from '@tanstack/react-query'
import { fetchSettings } from '@/api/dashboard'
import { queryKeys } from '@/api/queryKeys'
import { DEFAULT_SETTINGS } from '@/utils/constants'
import { formatDateTime, formatMoney } from '@/utils/format'

/**
 * Business settings (currency, timezone, today's business date).
 * They rarely change, so they are cached for the session; `today` is
 * refreshed every few minutes so the date picker's limit rolls over at midnight.
 */
export function useSettings() {
  return useQuery({
    queryKey: queryKeys.settings,
    queryFn: fetchSettings,
    staleTime: 5 * 60 * 1000,
    refetchInterval: 5 * 60 * 1000,
  })
}

/**
 * Formatters bound to the business currency and timezone, so every amount
 * and timestamp in the UI is presented the same way.
 */
export function useFormatters() {
  const { data } = useSettings()
  const currency = data?.currency ?? DEFAULT_SETTINGS.currency
  const timezone = data?.timezone ?? DEFAULT_SETTINGS.timezone

  return useMemo(
    () => ({
      currency,
      timezone,
      /** Format a decimal string as currency. */
      money: (amount: string) => formatMoney(amount, currency),
      /** Format an ISO timestamp in the business timezone. */
      dateTime: (iso: string) => formatDateTime(iso, timezone),
    }),
    [currency, timezone],
  )
}
