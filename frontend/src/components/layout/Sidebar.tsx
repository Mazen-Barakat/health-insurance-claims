import { NavLink, useLocation } from 'react-router-dom'
import { CalendarDays, FilePlus2, FileText, LayoutDashboard, ShieldPlus, Users, type LucideIcon } from 'lucide-react'
import { useSettings } from '@/hooks/useSettings'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/format'

interface NavItem {
  to: string
  label: string
  icon: LucideIcon
  /** Whether the item is the current section for the given path. */
  isCurrent: (pathname: string) => boolean
}

/** Main sections of the application, in the order the team uses them. */
const NAV_ITEMS: NavItem[] = [
  { to: '/', label: 'Dashboard', icon: LayoutDashboard, isCurrent: (path) => path === '/' },
  { to: '/members', label: 'Members', icon: Users, isCurrent: (path) => path.startsWith('/members') },
  {
    to: '/claims',
    label: 'Claims',
    icon: FileText,
    isCurrent: (path) => path.startsWith('/claims') && path !== '/claims/new',
  },
  { to: '/claims/new', label: 'Submit claim', icon: FilePlus2, isCurrent: (path) => path === '/claims/new' },
]

export interface SidebarProps {
  /** Called after a navigation link is followed, to close the mobile drawer. */
  onNavigate?: () => void
}

/**
 * Primary navigation: product identity, the four sections, and the business
 * date and currency the figures are shown in.
 */
export function Sidebar({ onNavigate }: SidebarProps) {
  const { pathname } = useLocation()
  const { data: settings } = useSettings()

  return (
    <div className="flex h-full flex-col border-r border-ink-200 bg-surface">
      <div className="flex items-center gap-3 px-6 py-6">
        <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
          <ShieldPlus className="h-5 w-5" aria-hidden="true" />
        </span>
        <div>
          <p className="text-[0.95rem] font-bold leading-tight text-ink-900">Claims Operations</p>
          <p className="text-xs text-ink-500">Health insurance</p>
        </div>
      </div>

      <nav aria-label="Main" className="flex-1 space-y-1 px-3 py-2">
        {NAV_ITEMS.map(({ to, label, icon: Icon, isCurrent }) => {
          const current = isCurrent(pathname)

          return (
            <NavLink
              key={to}
              to={to}
              onClick={onNavigate}
              aria-current={current ? 'page' : undefined}
              className={cn(
                'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold transition-colors duration-150',
                current ? 'bg-brand-50 text-brand-700' : 'text-ink-600 hover:bg-ink-100 hover:text-ink-900',
              )}
            >
              <Icon
                className={cn(
                  'h-5 w-5 transition-colors',
                  current ? 'text-brand-600' : 'text-ink-400 group-hover:text-ink-600',
                )}
                aria-hidden="true"
              />
              {label}
            </NavLink>
          )
        })}
      </nav>

      <div className="m-3 rounded-xl border border-ink-200 bg-ink-50 p-4">
        <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-500">
          <CalendarDays className="h-3.5 w-3.5" aria-hidden="true" />
          Business date
        </div>
        <p className="tabular mt-1 text-sm font-bold text-ink-900">
          {settings ? formatDate(settings.today) : 'Loading'}
        </p>
        <p className="mt-1.5 text-xs text-ink-500">
          {settings
            ? `Amounts in ${settings.currency}, ${settings.timezone.replace('_', ' ')} time`
            : 'Loading settings'}
        </p>
      </div>
    </div>
  )
}
