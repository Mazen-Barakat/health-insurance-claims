/**
 * Exact arithmetic on monetary amounts.
 *
 * The API sends amounts as decimal strings ("1250.50"). Comparing or
 * subtracting them as floats can be off by a cent (0.1 + 0.2 !== 0.3), so
 * every calculation here works on whole cents as integers. The largest
 * amount the system stores is 9,999,999,999.99, far below the largest
 * integer JavaScript represents exactly.
 */

/** Largest amount the backend accepts. */
export const MAX_AMOUNT = '9999999999.99'

/** A plain non-negative decimal with at most two fraction digits. */
const AMOUNT_PATTERN = /^\d+(\.\d{1,2})?$/

/**
 * Whether the text is a plain non-negative decimal with at most two decimals.
 */
export function isValidAmountFormat(value: string): boolean {
  return AMOUNT_PATTERN.test(value.trim())
}

/**
 * Convert a decimal string to whole cents without going through a float.
 * Returns null when the text is not a valid amount.
 */
export function toCents(value: string): number | null {
  const text = value.trim()
  const negative = text.startsWith('-')
  const unsigned = negative ? text.slice(1) : text

  if (!AMOUNT_PATTERN.test(unsigned)) {
    return null
  }

  const [whole, fraction = ''] = unsigned.split('.')
  const cents = Number(whole) * 100 + Number(fraction.padEnd(2, '0'))

  return negative ? -cents : cents
}

/**
 * Convert whole cents back to a decimal string with two fraction digits.
 */
export function fromCents(cents: number): string {
  const sign = cents < 0 ? '-' : ''
  const absolute = Math.abs(cents)

  return `${sign}${Math.floor(absolute / 100)}.${String(absolute % 100).padStart(2, '0')}`
}

/**
 * Compare two amounts: negative, zero or positive when `a` is less than,
 * equal to, or greater than `b`. Invalid amounts count as zero.
 */
export function compareAmounts(a: string, b: string): number {
  return (toCents(a) ?? 0) - (toCents(b) ?? 0)
}

/**
 * `a` minus `b` as a decimal string.
 */
export function subtractAmounts(a: string, b: string): string {
  return fromCents((toCents(a) ?? 0) - (toCents(b) ?? 0))
}

/**
 * `amount` as a percentage of `total`, clamped to 0-100. For display only.
 */
export function percentageOf(amount: string, total: string): number {
  const totalCents = toCents(total) ?? 0

  if (totalCents <= 0) {
    return 0
  }

  return Math.min(100, Math.max(0, ((toCents(amount) ?? 0) / totalCents) * 100))
}
