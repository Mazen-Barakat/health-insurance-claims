import { useEffect, useId, useRef, type ReactNode } from 'react'
import { createPortal } from 'react-dom'
import { X } from 'lucide-react'
import { cn } from '@/utils/cn'

/** Elements that can receive keyboard focus inside the dialog. */
const FOCUSABLE =
  'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled])'

export interface ModalProps {
  /** Whether the dialog is shown. */
  open: boolean
  /** Called when the user dismisses the dialog (Escape, backdrop or close button). */
  onClose: () => void
  /** Heading, also used as the dialog's accessible name. */
  title: string
  /** Supporting text under the heading. */
  description?: ReactNode
  /** Icon shown before the heading. */
  icon?: ReactNode
  /** Prevents dismissal while an action is in progress. */
  busy?: boolean
  /** Buttons shown at the bottom of the dialog. */
  footer?: ReactNode
  children: ReactNode
}

/**
 * An accessible modal dialog.
 *
 * Focus moves into the dialog when it opens, stays inside it while tabbing,
 * and returns to the element that opened it when it closes. Escape and a
 * click on the backdrop dismiss it, unless `busy`.
 */
export function Modal({ open, onClose, title, description, icon, busy = false, footer, children }: ModalProps) {
  const titleId = useId()
  const descriptionId = useId()
  const panelRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (!open) {
      return
    }

    const previouslyFocused = document.activeElement as HTMLElement | null
    const panel = panelRef.current

    // Prefer the first form control; fall back to the dialog itself.
    const initial = panel?.querySelector<HTMLElement>('textarea, input, select') ?? panel
    initial?.focus()

    const originalOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'

    return () => {
      document.body.style.overflow = originalOverflow
      previouslyFocused?.focus()
    }
  }, [open])

  useEffect(() => {
    if (!open) {
      return
    }

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape' && !busy) {
        event.stopPropagation()
        onClose()
        return
      }

      if (event.key !== 'Tab' || !panelRef.current) {
        return
      }

      // Keep keyboard focus inside the dialog.
      const focusable = Array.from(panelRef.current.querySelectorAll<HTMLElement>(FOCUSABLE))
      const first = focusable[0]
      const last = focusable[focusable.length - 1]

      if (!first || !last) {
        event.preventDefault()
      } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
      }
    }

    document.addEventListener('keydown', handleKeyDown)

    return () => document.removeEventListener('keydown', handleKeyDown)
  }, [open, busy, onClose])

  if (!open) {
    return null
  }

  return createPortal(
    <div className="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
      <div
        className="absolute inset-0 animate-fade-in bg-slate-900/50 backdrop-blur-sm"
        aria-hidden="true"
        onClick={busy ? undefined : onClose}
      />
      <div
        ref={panelRef}
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        aria-describedby={description ? descriptionId : undefined}
        tabIndex={-1}
        className="relative w-full max-w-lg animate-slide-up rounded-2xl bg-white shadow-raised focus:outline-none"
      >
        <div className="flex items-start gap-4 px-6 pt-6">
          {icon && <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl">{icon}</span>}
          <div className="min-w-0 flex-1">
            <h2 id={titleId} className="text-lg font-semibold text-slate-900">
              {title}
            </h2>
            {description && (
              <p id={descriptionId} className="mt-1 text-sm text-slate-500">
                {description}
              </p>
            )}
          </div>
          <button
            type="button"
            onClick={onClose}
            disabled={busy}
            className={cn(
              'rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600',
              'disabled:cursor-not-allowed disabled:opacity-50',
            )}
          >
            <X className="h-5 w-5" aria-hidden="true" />
            <span className="sr-only">Close</span>
          </button>
        </div>
        <div className="px-6 py-5">{children}</div>
        {footer && (
          <div className="flex flex-col-reverse gap-3 rounded-b-2xl border-t border-slate-100 bg-slate-50/70 px-6 py-4 sm:flex-row sm:justify-end">
            {footer}
          </div>
        )}
      </div>
    </div>,
    document.body,
  )
}
