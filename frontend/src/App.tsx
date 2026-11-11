import { Route, Routes } from 'react-router-dom'
import { AppLayout } from '@/components/layout/AppLayout'
import { ClaimReviewPage } from '@/pages/ClaimReviewPage'
import { ClaimsPage } from '@/pages/ClaimsPage'
import { MemberDetailPage } from '@/pages/MemberDetailPage'
import { MembersPage } from '@/pages/MembersPage'
import { NotFoundPage } from '@/pages/NotFoundPage'
import { PlaceholderPage } from '@/pages/PlaceholderPage'
import { SubmitClaimPage } from '@/pages/SubmitClaimPage'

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
        <Route index element={<PlaceholderPage title="Dashboard" />} />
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
