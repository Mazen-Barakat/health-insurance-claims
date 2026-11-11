/**
 * Formatting helpers for money, dates and counts.
 */

/**
 * Format a decimal string as currency, e.g. "EGP 1,250.50".
 * Number() is used for display only; amounts up to the system maximum are
 * represented exactly at two decimals.
 */
export function formatMoney(amount: string, currency: string): string {
  const value = Number(amount)

  if (Number.isNaN(value)) {
    return amount
  }

  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency,
    currencyDisplay: 'code',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value)
}

/**
 * Format a decimal string as a compact figure for headline cards, e.g. "118.2K".
 */
export function formatCompactMoney(amount: string): string {
  return new Intl.NumberFormat('en-US', {
    notation: 'compact',
    maximumFractionDigits: 1,
  }).format(Number(amount))
}

/**
 * Format a calendar day ("2026-03-10") as "10 Mar 2026".
 * The parts are read directly so no timezone conversion can shift the day.
 */
export function formatDate(day: string): string {
  const [year, month, date] = day.split('-').map(Number)

  if (!year || !month || !date) {
    return day
  }

  return new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
  }).format(new Date(Date.UTC(year, month - 1, date)))
}

/**
 * Format an ISO timestamp as "12 Mar 2026, 10:30" in the given timezone.
 */
export function formatDateTime(iso: string, timeZone: string): string {
  const instant = new Date(iso)

  if (Number.isNaN(instant.getTime())) {
    return iso
  }

  return new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
    timeZone,
  }).format(instant)
}

/**
 * Format a coverage period as "1 Jan 2026 to 31 Dec 2026".
 */
export function formatPeriod(start: string, end: string): string {
  return `${formatDate(start)} to ${formatDate(end)}`
}

/**
 * Format a whole number with thousands separators.
 */
export function formatCount(value: number): string {
  return new Intl.NumberFormat('en-US').format(value)
}

/**
 * "1 claim" / "3 claims".
 */
export function pluralise(count: number, singular: string, plural = `${singular}s`): string {
  return `${formatCount(count)} ${count === 1 ? singular : plural}`
}

/**
 * Initials of a name for avatar placeholders, e.g. "Layla Hassan" -> "LH".
 */
export function initials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean)

  return ((parts[0]?.[0] ?? '') + (parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '')).toUpperCase()
}
