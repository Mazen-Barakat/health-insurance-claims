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
    <div className="flex h-full flex-col bg-gradient-to-b from-brand-950 via-brand-950 to-brand-900 text-white">
      <div className="flex items-center gap-3 px-6 py-6">
        <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500 shadow-lg shadow-brand-500/30">
          <ShieldPlus className="h-5 w-5" aria-hidden="true" />
        </span>
        <div>
          <p className="text-[0.95rem] font-semibold leading-tight">Claims Operations</p>
          <p className="text-xs text-brand-200/80">Health insurance</p>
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
                'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors duration-150',
                'focus-visible:ring-offset-brand-950',
                current ? 'bg-white/10 text-white shadow-inner' : 'text-brand-100/80 hover:bg-white/5 hover:text-white',
              )}
            >
              <Icon
                className={cn(
                  'h-5 w-5 transition-colors',
                  current ? 'text-brand-300' : 'text-brand-300/60 group-hover:text-brand-300',
                )}
                aria-hidden="true"
              />
              {label}
            </NavLink>
          )
        })}
      </nav>

      <div className="m-3 rounded-xl border border-white/10 bg-white/5 p-4">
        <div className="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-brand-200/70">
          <CalendarDays className="h-3.5 w-3.5" aria-hidden="true" />
          Business date
        </div>
        <p className="mt-1 text-sm font-semibold">{settings ? formatDate(settings.today) : '—'}</p>
        <p className="mt-2 text-xs text-brand-200/70">
          Amounts in {settings?.currency ?? '—'} · {settings?.timezone.replace('_', ' ') ?? '—'}
        </p>
      </div>
    </div>
  )
}
