import { describe, expect, it } from 'vitest'
import {
  formatDate,
  formatDateTime,
  formatMoney,
  formatPeriod,
  formatWaitingTime,
  greeting,
  initials,
  pluralise,
} from '@/utils/format'

/** Intl separates the currency code from the number with a non-breaking space. */
const NBSP = String.fromCharCode(160)

/** Replace non-breaking spaces so expectations can be written with ordinary ones. */
const plain = (text: string): string => text.split(NBSP).join(' ')

describe('formatMoney', () => {
  it('formats with the currency code, separators and two decimals', () => {
    expect(plain(formatMoney('1250.5', 'EGP'))).toBe('EGP 1,250.50')
    expect(plain(formatMoney('0.00', 'EGP'))).toBe('EGP 0.00')
    expect(plain(formatMoney('9999999999.99', 'EGP'))).toBe('EGP 9,999,999,999.99')
  })

  it('returns the input unchanged when it is not a number', () => {
    expect(formatMoney('n/a', 'EGP')).toBe('n/a')
  })
})

describe('formatDate', () => {
  it('formats a calendar day without shifting it across timezones', () => {
    expect(formatDate('2026-01-01')).toBe('1 Jan 2026')
    expect(formatDate('2026-12-31')).toBe('31 Dec 2026')
  })

  it('returns the input unchanged when it is not a date', () => {
    expect(formatDate('soon')).toBe('soon')
  })
})

describe('formatDateTime', () => {
  it('shows the instant in the business timezone', () => {
    // 22:30 UTC on 15 June is 01:30 on 16 June in Cairo (UTC+3 in summer).
    expect(formatDateTime('2026-06-15T22:30:00Z', 'Africa/Cairo')).toBe('16 Jun 2026, 01:30')
    expect(formatDateTime('2026-06-15T22:30:00Z', 'UTC')).toBe('15 Jun 2026, 22:30')
  })
})

describe('formatPeriod', () => {
  it('joins the start and end of a coverage period', () => {
    expect(formatPeriod('2026-01-01', '2026-12-31')).toBe('1 Jan 2026 to 31 Dec 2026')
  })
})

describe('pluralise', () => {
  it('chooses the singular or plural form', () => {
    expect(pluralise(1, 'claim')).toBe('1 claim')
    expect(pluralise(0, 'claim')).toBe('0 claims')
    expect(pluralise(1200, 'policy', 'policies')).toBe('1,200 policies')
  })
})

describe('initials', () => {
  it('uses the first and last name', () => {
    expect(initials('Layla Hassan')).toBe('LH')
    expect(initials('Nour El-Sayed Ali')).toBe('NA')
    expect(initials('Cher')).toBe('C')
  })
})

describe('formatWaitingTime', () => {
  const now = new Date('2026-06-15T12:00:00Z')

  it('counts whole days since the moment', () => {
    expect(formatWaitingTime('2026-06-15T08:00:00Z', now)).toBe('today')
    expect(formatWaitingTime('2026-06-14T11:00:00Z', now)).toBe('1 day')
    expect(formatWaitingTime('2026-05-01T12:00:00Z', now)).toBe('45 days')
  })
})

describe('greeting', () => {
  it('follows the time of day in the business timezone', () => {
    // Cairo is UTC+3 in summer.
    expect(greeting('Africa/Cairo', new Date('2026-06-15T06:00:00Z'))).toBe('Good morning')
    expect(greeting('Africa/Cairo', new Date('2026-06-15T11:00:00Z'))).toBe('Good afternoon')
    expect(greeting('Africa/Cairo', new Date('2026-06-15T16:00:00Z'))).toBe('Good evening')
  })
})
