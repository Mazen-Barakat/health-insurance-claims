import {
  forwardRef,
  type InputHTMLAttributes,
  type ReactNode,
  type SelectHTMLAttributes,
  type TextareaHTMLAttributes,
} from 'react'
import { AlertCircle } from 'lucide-react'
import { fieldDescriptionId } from '@/components/ui/fieldIds'
import { cn } from '@/utils/cn'

/** Shared look of text inputs, selects and text areas. */
const CONTROL_CLASSES = cn(
  'block w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm',
  'placeholder:text-slate-400 transition-colors duration-150',
  'hover:border-slate-400 focus:border-brand-500 focus:outline-none focus:ring-0 focus:shadow-focus',
  'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500',
  'aria-[invalid=true]:border-rose-400 aria-[invalid=true]:focus:border-rose-500',
)

export interface FieldProps {
  /** Id of the control this field labels. */
  htmlFor: string
  /** Visible label. */
  label: string
  /** Marks the field as mandatory. */
  required?: boolean
  /** Guidance shown under the control when there is no error. */
  hint?: ReactNode
  /** Validation message. Replaces the hint and is announced to screen readers. */
  error?: string
  className?: string
  children: ReactNode
}

/**
 * Wraps a form control with its label, hint and error message.
 *
 * The control should set `aria-describedby` to `fieldDescriptionId(htmlFor)`
 * and `aria-invalid` when there is an error, so assistive technology reads
 * the message together with the control.
 */
export function Field({ htmlFor, label, required = false, hint, error, className, children }: FieldProps) {
  return (
    <div className={cn('space-y-1.5', className)}>
      <label htmlFor={htmlFor} className="block text-sm font-medium text-slate-800">
        {label}
        {required && (
          <span className="ml-0.5 text-rose-600" aria-hidden="true">
            *
          </span>
        )}
      </label>
      {children}
      {error ? (
        <p id={fieldDescriptionId(htmlFor)} role="alert" className="flex items-start gap-1.5 text-sm text-rose-600">
          <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
          {error}
        </p>
      ) : (
        hint && (
          <p id={fieldDescriptionId(htmlFor)} className="text-sm text-slate-500">
            {hint}
          </p>
        )
      )}
    </div>
  )
}

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  /** Element shown inside the input on the left, such as an icon. */
  leading?: ReactNode
  /** Element shown inside the input on the right, such as a currency code. */
  trailing?: ReactNode
}

/**
 * Text input with optional leading and trailing adornments.
 */
export const Input = forwardRef<HTMLInputElement, InputProps>(function Input(
  { leading, trailing, className, ...props },
  ref,
) {
  return (
    <div className="relative">
      {leading && (
        <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
          {leading}
        </span>
      )}
      <input
        ref={ref}
        className={cn(CONTROL_CLASSES, 'h-11', leading && 'pl-10', trailing && 'pr-14', className)}
        {...props}
      />
      {trailing && (
        <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm font-medium text-slate-400">
          {trailing}
        </span>
      )}
    </div>
  )
})

/**
 * Native select styled like the other controls.
 */
export const Select = forwardRef<HTMLSelectElement, SelectHTMLAttributes<HTMLSelectElement>>(function Select(
  { className, children, ...props },
  ref,
) {
  return (
    <select ref={ref} className={cn(CONTROL_CLASSES, 'h-11 pr-9', className)} {...props}>
      {children}
    </select>
  )
})

/**
 * Multi-line text input.
 */
export const Textarea = forwardRef<HTMLTextAreaElement, TextareaHTMLAttributes<HTMLTextAreaElement>>(function Textarea(
  { className, rows = 4, ...props },
  ref,
) {
  return <textarea ref={ref} rows={rows} className={cn(CONTROL_CLASSES, 'resize-y py-2.5', className)} {...props} />
})
