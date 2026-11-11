import type { ReactNode } from 'react'
import { AlertTriangle, CheckCircle2, Info, XCircle } from 'lucide-react'
import { cn } from '@/utils/cn'

/** Severity of an alert. */
export type AlertTone = 'info' | 'success' | 'warning' | 'danger'

const TONES: Record<AlertTone, { container: string; icon: string; Icon: typeof Info }> = {
  info: { container: 'border-brand-200 bg-brand-50 text-brand-900', icon: 'text-brand-600', Icon: Info },
  success: {
    container: 'border-success-200 bg-success-50 text-success-900',
    icon: 'text-success-600',
    Icon: CheckCircle2,
  },
  warning: {
    container: 'border-warning-200 bg-warning-50 text-warning-900',
    icon: 'text-warning-600',
    Icon: AlertTriangle,
  },
  danger: { container: 'border-danger-200 bg-danger-50 text-danger-900', icon: 'text-danger-600', Icon: XCircle },
}

export interface AlertProps {
  /** Severity. Defaults to "info". */
  tone?: AlertTone
  /** Short summary of the message. */
  title: string
  /** Details and, where useful, what to do next. */
  children?: ReactNode
  /** Controls shown under the message. */
  action?: ReactNode
  className?: string
}

/**
 * An inline message that explains a state or problem in context.
 * Warnings and errors are announced to screen readers when they appear.
 */
export function Alert({ tone = 'info', title, children, action, className }: AlertProps) {
  const { container, icon, Icon } = TONES[tone]

  return (
    <div
      role={tone === 'danger' || tone === 'warning' ? 'alert' : 'status'}
      className={cn('flex gap-3 rounded-xl border px-4 py-3.5', container, className)}
    >
      <Icon className={cn('mt-0.5 h-5 w-5 shrink-0', icon)} aria-hidden="true" />
      <div className="min-w-0 flex-1">
        <p className="text-sm font-semibold">{title}</p>
        {children && <div className="mt-1 text-sm opacity-90">{children}</div>}
        {action && <div className="mt-3">{action}</div>}
      </div>
    </div>
  )
}
