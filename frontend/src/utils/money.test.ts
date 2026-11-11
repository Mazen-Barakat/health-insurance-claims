import { describe, expect, it } from 'vitest'
import {
  compareAmounts,
  fromCents,
  isValidAmountFormat,
  percentageOf,
  subtractAmounts,
  toCents,
} from '@/utils/money'

describe('toCents', () => {
  it('converts decimal strings to whole cents', () => {
    expect(toCents('0')).toBe(0)
    expect(toCents('1')).toBe(100)
    expect(toCents('1.5')).toBe(150)
    expect(toCents('1.05')).toBe(105)
    expect(toCents('1250.50')).toBe(125050)
    expect(toCents(' 42.10 ')).toBe(4210)
    expect(toCents('-0.01')).toBe(-1)
  })

  it('is exact where float multiplication is not', () => {
    // 1.15 * 100 === 114.99999999999999 with floats.
    expect(toCents('1.15')).toBe(115)
    expect(toCents('0.29')).toBe(29)
    expect(toCents('9999999999.99')).toBe(999999999999)
  })

  it('rejects anything that is not a plain two-decimal number', () => {
    for (const value of ['', 'abc', '1.234', '1e3', '1,000', '.5', '5.', '$5', '--1']) {
      expect(toCents(value)).toBeNull()
    }
  })
})

describe('fromCents', () => {
  it('formats cents with two fraction digits', () => {
    expect(fromCents(0)).toBe('0.00')
    expect(fromCents(5)).toBe('0.05')
    expect(fromCents(125050)).toBe('1250.50')
    expect(fromCents(-100000)).toBe('-1000.00')
  })
})

describe('compareAmounts', () => {
  it('compares numerically, not alphabetically', () => {
    expect(compareAmounts('99.99', '100.00')).toBeLessThan(0)
    expect(compareAmounts('100.00', '99.99')).toBeGreaterThan(0)
    expect(compareAmounts('4000', '4000.00')).toBe(0)
  })

  it('detects a one cent difference', () => {
    expect(compareAmounts('4000.01', '4000.00')).toBeGreaterThan(0)
    expect(compareAmounts('0.30', '0.30')).toBe(0)
  })
})

describe('subtractAmounts', () => {
  it('subtracts exactly', () => {
    expect(subtractAmounts('10000.00', '6000.00')).toBe('4000.00')
    expect(subtractAmounts('0.30', '0.10')).toBe('0.20')
    expect(subtractAmounts('4000.00', '5000.00')).toBe('-1000.00')
  })
})

describe('percentageOf', () => {
  it('returns the share of a total, clamped to 0-100', () => {
    expect(percentageOf('6000.00', '10000.00')).toBe(60)
    expect(percentageOf('15000.00', '10000.00')).toBe(100)
    expect(percentageOf('100.00', '0.00')).toBe(0)
  })
})

describe('isValidAmountFormat', () => {
  it('accepts at most two decimal places', () => {
    expect(isValidAmountFormat('100')).toBe(true)
    expect(isValidAmountFormat('100.5')).toBe(true)
    expect(isValidAmountFormat('100.55')).toBe(true)
    expect(isValidAmountFormat('100.555')).toBe(false)
    expect(isValidAmountFormat('-100')).toBe(false)
  })
})
