import { lazy } from 'react'
import { Route, Routes } from 'react-router-dom'
import { AppLayout } from '@/components/layout/AppLayout'

/*
 * Each page is loaded on first visit, so the initial download contains only
 * the application shell and the page being opened. While a page's code
 * loads, AppLayout shows a skeleton inside the shell.
 */
const DashboardPage = lazy(() => import('@/pages/DashboardPage').then((m) => ({ default: m.DashboardPage })))
const MembersPage = lazy(() => import('@/pages/MembersPage').then((m) => ({ default: m.MembersPage })))
const MemberDetailPage = lazy(() => import('@/pages/MemberDetailPage').then((m) => ({ default: m.MemberDetailPage })))
const ClaimsPage = lazy(() => import('@/pages/ClaimsPage').then((m) => ({ default: m.ClaimsPage })))
const SubmitClaimPage = lazy(() => import('@/pages/SubmitClaimPage').then((m) => ({ default: m.SubmitClaimPage })))
const ClaimReviewPage = lazy(() => import('@/pages/ClaimReviewPage').then((m) => ({ default: m.ClaimReviewPage })))
const NotFoundPage = lazy(() => import('@/pages/NotFoundPage').then((m) => ({ default: m.NotFoundPage })))

/**
 * Route table. Every page renders inside the application shell.
 *
 * "/claims/new" is declared before "/claims/:claimId" for readability;
 * React Router ranks static segments above dynamic ones either way.
 */
export function App() {
  return (
    <Routes>
      <Route element={<AppLayout />}>
        <Route index element={<DashboardPage />} />
        <Route path="members" element={<MembersPage />} />
        <Route path="members/:memberId" element={<MemberDetailPage />} />
        <Route path="claims" element={<ClaimsPage />} />
        <Route path="claims/new" element={<SubmitClaimPage />} />
        <Route path="claims/:claimId" element={<ClaimReviewPage />} />
        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  )
}
