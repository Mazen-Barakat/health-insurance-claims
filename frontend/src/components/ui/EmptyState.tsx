import { useState, type ReactNode } from 'react'
import { cn } from '@/utils/cn'

export interface EmptyStateProps {
  /** Icon shown when there is no image, or over the image fallback. */
  icon: ReactNode
  /** What is empty, in plain words. */
  title: string
  /** Why it is empty and what to do next. */
  description: ReactNode
  /** Optional illustrative photo shown above the text. */
  imageUrl?: string
  /** Primary next step, usually a button or link. */
  action?: ReactNode
  className?: string
}

/**
 * Shown in place of a list or result that has nothing to display. It always
 * explains why and, where possible, offers the next step.
 */
export function EmptyState({ icon, title, description, imageUrl, action, className }: EmptyStateProps) {
  const [imageFailed, setImageFailed] = useState(false)
  const showImage = imageUrl && !imageFailed

  return (
    <div className={cn('flex flex-col items-center px-6 py-12 text-center', className)}>
      {showImage ? (
        <div className="relative mb-6 h-32 w-56 overflow-hidden rounded-2xl bg-brand-100 shadow-card">
          <img
            src={imageUrl}
            alt=""
            loading="lazy"
            onError={() => setImageFailed(true)}
            className="h-full w-full object-cover"
          />
          <div className="absolute inset-0 bg-gradient-to-t from-brand-900/40 to-transparent" />
          <span className="absolute bottom-3 left-3 flex h-9 w-9 items-center justify-center rounded-lg bg-white/95 text-brand-600 shadow-sm">
            {icon}
          </span>
        </div>
      ) : (
        <span className="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 ring-8 ring-brand-50/50">
          {icon}
        </span>
      )}
      <h3 className="text-base font-semibold text-slate-900">{title}</h3>
      <p className="mt-1.5 max-w-md text-sm text-slate-500">{description}</p>
      {action && <div className="mt-6">{action}</div>}
    </div>
  )
}
