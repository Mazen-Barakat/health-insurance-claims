import type { Config } from 'tailwindcss'

/**
 * Design tokens for the claims operations UI.
 *
 * Components use these semantic colour families, never Tailwind's raw
 * palette, so the whole look is defined here:
 *
 *  - `ink`      cool neutral ramp for text, borders and surfaces
 *  - `brand`    the single primary colour (actions, links, selection)
 *  - `success`  approved / positive      `warning`  pending / attention
 *  - `danger`   rejected / destructive   `plum`, `aqua`  avatar tints only
 *
 * Text pairs were checked with a WCAG 2.2 contrast checker: `ink-500` and
 * darker pass AA (4.5:1) on white and on `ink-50`/`ink-100`; `ink-400` is
 * for icons and borders only (3:1).
 */
export default {
  content: ['./index.html', './src/**/*.{ts,tsx}'],
  theme: {
    extend: {
      screens: {
        // Wide desktop: room for the claims table's submission-time column.
        wide: '1400px',
      },
      colors: {
        ink: {
          50: '#f7f8fa',
          100: '#eef1f5',
          200: '#e1e6ed',
          300: '#c9d1dc',
          400: '#808b9c',
          500: '#5d6878',
          600: '#4b5565',
          700: '#3a4351',
          800: '#272f3b',
          900: '#18202c',
          950: '#0d131c',
        },
        brand: {
          50: '#eef5ff',
          100: '#d9e8ff',
          200: '#bcd6ff',
          300: '#8ebdff',
          400: '#5a98f8',
          500: '#3477f0',
          600: '#1f5fd6',
          700: '#1a4cad',
          800: '#1b418c',
          900: '#1b376f',
          950: '#122246',
        },
        success: {
          50: '#edfaf3',
          100: '#d3f3e1',
          200: '#a9e6c6',
          300: '#74d2a5',
          400: '#3fb882',
          500: '#1f9d68',
          600: '#148054',
          700: '#126746',
          800: '#12523a',
          900: '#104431',
        },
        warning: {
          50: '#fff8eb',
          100: '#feecc7',
          200: '#fdd78a',
          300: '#fbbd4d',
          400: '#f6a524',
          500: '#e2870c',
          600: '#c06a07',
          700: '#9a4f0b',
          800: '#7d3f10',
          900: '#683511',
        },
        danger: {
          50: '#fff1f2',
          100: '#ffe0e3',
          200: '#fec6cc',
          300: '#fd9aa5',
          400: '#f86476',
          500: '#ec384f',
          600: '#d21f3b',
          700: '#b01732',
          800: '#93172f',
          900: '#7d182e',
        },
        plum: {
          100: '#efe9fd',
          700: '#6233c4',
        },
        aqua: {
          100: '#d9f3f6',
          700: '#0f6876',
        },
        surface: {
          DEFAULT: '#fefefe',
          muted: '#f4f6f9',
          sunken: '#eef1f5',
        },
      },
      fontFamily: {
        sans: [
          '"Plus Jakarta Sans"',
          'ui-sans-serif',
          'system-ui',
          '-apple-system',
          'Segoe UI',
          'Roboto',
          'sans-serif',
        ],
      },
      fontSize: {
        // Slightly tighter than the defaults: data screens read better compact.
        xs: ['0.75rem', { lineHeight: '1.125rem' }],
        sm: ['0.875rem', { lineHeight: '1.375rem' }],
      },
      boxShadow: {
        // Depth is used sparingly: most surfaces are flat with a hairline border.
        card: '0 1px 2px rgba(13, 19, 28, 0.04)',
        raised: '0 1px 2px rgba(13, 19, 28, 0.04), 0 8px 24px -8px rgba(13, 19, 28, 0.14)',
        focus: '0 0 0 4px rgba(52, 119, 240, 0.18)',
      },
      borderRadius: {
        xl: '0.75rem',
        '2xl': '1rem',
      },
      keyframes: {
        'fade-in': {
          from: { opacity: '0' },
          to: { opacity: '1' },
        },
        'slide-up': {
          from: { opacity: '0', transform: 'translateY(12px) scale(0.98)' },
          to: { opacity: '1', transform: 'translateY(0) scale(1)' },
        },
        'slide-in-left': {
          from: { transform: 'translateX(-100%)' },
          to: { transform: 'translateX(0)' },
        },
        shimmer: {
          '100%': { transform: 'translateX(100%)' },
        },
      },
      animation: {
        'fade-in': 'fade-in 150ms ease-out',
        'slide-up': 'slide-up 180ms ease-out',
        'slide-in-left': 'slide-in-left 200ms ease-out',
        shimmer: 'shimmer 1.6s infinite',
      },
    },
  },
  plugins: [],
} satisfies Config
