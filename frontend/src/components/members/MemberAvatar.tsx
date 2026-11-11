import { cn } from '@/utils/cn'
import { initials } from '@/utils/format'

/** Background tints cycled through so neighbouring members are easy to tell apart. */
const TINTS = [
  'bg-brand-100 text-brand-700',
  'bg-success-100 text-success-700',
  'bg-plum-100 text-plum-700',
  'bg-warning-100 text-warning-800',
  'bg-aqua-100 text-aqua-700',
  'bg-danger-100 text-danger-700',
]

export interface MemberAvatarProps {
  /** Member's full name; its initials are shown. */
  name: string
  /** Stable number (the member id) used to pick a tint. */
  seed: number
  /** Diameter. Defaults to "md". */
  size?: 'md' | 'lg'
}

/**
 * A member's initials in a tinted circle. Decorative: the name is always
 * shown next to it, so it is hidden from screen readers.
 */
export function MemberAvatar({ name, seed, size = 'md' }: MemberAvatarProps) {
  return (
    <span
      aria-hidden="true"
      className={cn(
        'flex shrink-0 items-center justify-center rounded-full font-semibold',
        size === 'lg' ? 'h-16 w-16 text-xl' : 'h-11 w-11 text-sm',
        TINTS[Math.abs(seed) % TINTS.length],
      )}
    >
      {initials(name)}
    </span>
  )
}
