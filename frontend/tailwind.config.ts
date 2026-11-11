import type { Config } from 'tailwindcss'

/**
 * Design tokens for the claims operations UI.
 *
 * A calm clinical palette: a confident blue for actions and navigation,
 * slate neutrals for text and surfaces, and one accent per claim status
 * (green approved, amber pending, red rejected).
 */
export default {
  content: ['./index.html', './src/**/*.{ts,tsx}'],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#eff6ff',
          100: '#dbeafe',
          200: '#bfdbfe',
          300: '#93c5fd',
          400: '#5ba3f5',
          500: '#2f7fe6',
          600: '#1d64cc',
          700: '#1a50a5',
          800: '#1b4484',
          900: '#18366a',
          950: '#0f2244',
        },
        surface: {
          DEFAULT: '#ffffff',
          muted: '#f6f8fb',
          sunken: '#eef2f7',
        },
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
      },
      boxShadow: {
        card: '0 1px 2px rgba(15, 34, 68, 0.04), 0 4px 16px -4px rgba(15, 34, 68, 0.08)',
        raised: '0 2px 4px rgba(15, 34, 68, 0.05), 0 12px 32px -8px rgba(15, 34, 68, 0.16)',
        focus: '0 0 0 4px rgba(47, 127, 230, 0.18)',
      },
      borderRadius: {
        xl: '0.875rem',
        '2xl': '1.125rem',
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
