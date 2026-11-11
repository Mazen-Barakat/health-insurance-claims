import { Suspense, useEffect, useState } from 'react'
import { Link, Outlet, useLocation } from 'react-router-dom'
import { Menu, ShieldPlus, X } from 'lucide-react'
import { PageSkeleton } from '@/components/layout/PageSkeleton'
import { Sidebar } from '@/components/layout/Sidebar'

/**
 * Application shell: a fixed sidebar on desktop, and on tablet a top bar
 * with a slide-in navigation drawer. Page content renders in the main area.
 */
export function AppLayout() {
  const [drawerOpen, setDrawerOpen] = useState(false)
  const { pathname } = useLocation()

  // Start each page at the top, as a full page load would.
  useEffect(() => {
    window.scrollTo({ top: 0 })
  }, [pathname])

  // Close the drawer with Escape.
  useEffect(() => {
    if (!drawerOpen) {
      return
    }

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') {
        setDrawerOpen(false)
      }
    }

    document.addEventListener('keydown', handleKeyDown)

    return () => document.removeEventListener('keydown', handleKeyDown)
  }, [drawerOpen])

  return (
    <div className="min-h-screen">
      <a
        href="#main-content"
        className="sr-only left-4 top-4 z-50 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-brand-700 shadow-raised focus:not-sr-only focus:fixed"
      >
        Skip to main content
      </a>

      {/* Desktop sidebar */}
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block">
        <Sidebar />
      </aside>

      {/* Tablet top bar */}
      <div className="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:hidden">
        <Link to="/" className="flex items-center gap-2.5 rounded-lg">
          <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white">
            <ShieldPlus className="h-5 w-5" aria-hidden="true" />
          </span>
          <span className="text-sm font-semibold text-slate-900">Claims Operations</span>
        </Link>
        <button
          type="button"
          onClick={() => setDrawerOpen(true)}
          aria-expanded={drawerOpen}
          aria-controls="navigation-drawer"
          className="rounded-lg p-2 text-slate-600 transition-colors hover:bg-slate-100"
        >
          <Menu className="h-6 w-6" aria-hidden="true" />
          <span className="sr-only">Open navigation</span>
        </button>
      </div>

      {/* Tablet drawer */}
      {drawerOpen && (
        <div className="fixed inset-0 z-40 lg:hidden">
          <div
            className="absolute inset-0 animate-fade-in bg-slate-900/50"
            aria-hidden="true"
            onClick={() => setDrawerOpen(false)}
          />
          <div id="navigation-drawer" className="absolute inset-y-0 left-0 w-72 animate-slide-in-left shadow-raised">
            <Sidebar onNavigate={() => setDrawerOpen(false)} />
            <button
              type="button"
              onClick={() => setDrawerOpen(false)}
              className="absolute right-3 top-5 rounded-lg p-2 text-brand-100 transition-colors hover:bg-white/10 focus-visible:ring-offset-brand-950"
            >
              <X className="h-5 w-5" aria-hidden="true" />
              <span className="sr-only">Close navigation</span>
            </button>
          </div>
        </div>
      )}

      <main id="main-content" tabIndex={-1} className="focus:outline-none lg:pl-64">
        <div className="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
          <Suspense fallback={<PageSkeleton />}>
            <Outlet />
          </Suspense>
        </div>
      </main>
    </div>
  )
}
