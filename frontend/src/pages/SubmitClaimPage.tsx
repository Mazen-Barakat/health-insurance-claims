import { useNavigate, useSearchParams } from 'react-router-dom'
import type { UseFormSetError } from 'react-hook-form'
import { toast } from 'sonner'
import { isApiError } from '@/api/client'
import { ClaimForm } from '@/components/claims/ClaimForm'
import { PageHeader } from '@/components/layout/PageHeader'
import { Card, CardBody } from '@/components/ui/Card'
import { ErrorState } from '@/components/ui/ErrorState'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'
import { useSubmitClaim } from '@/hooks/useClaimMutations'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useMembers } from '@/hooks/useMembers'
import { useProviders } from '@/hooks/useProviders'
import { useFormatters, useSettings } from '@/hooks/useSettings'
import type { ClaimFormValues } from '@/schemas/claimForm'

/** Form fields, so server errors can be shown next to the right one. */
const FIELDS: (keyof ClaimFormValues)[] = ['member_id', 'provider_name', 'treatment_date', 'amount']

/**
 * Submit a claim. Loads what the form needs, saves the claim, and opens it
 * once saved. Every new claim starts as Pending.
 */
export function SubmitClaimPage() {
  useDocumentTitle('Submit a claim')

  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const { money } = useFormatters()
  const settings = useSettings()
  const members = useMembers()
  const providers = useProviders()
  const submitClaim = useSubmitClaim()

  async function handleSubmit(values: ClaimFormValues, setError: UseFormSetError<ClaimFormValues>) {
    try {
      const claim = await submitClaim.mutateAsync({
        member_id: Number(values.member_id),
        provider_name: values.provider_name.trim(),
        treatment_date: values.treatment_date,
        amount: values.amount.trim(),
      })

      toast.success(`Claim ${claim.reference} submitted`, {
        description: `${money(claim.amount)} for ${claim.member.full_name} is waiting for review.`,
      })
      navigate(`/claims/${claim.id}`)
    } catch (error) {
      if (isApiError(error)) {
        for (const [field, messages] of Object.entries(error.fieldErrors)) {
          if (FIELDS.includes(field as keyof ClaimFormValues)) {
            setError(field as keyof ClaimFormValues, { type: 'server', message: messages[0] }, { shouldFocus: true })
          }
        }
      }
      toast.error('The claim was not submitted', {
        description: isApiError(error) ? error.message : 'Please try again.',
      })
    }
  }

  const header = (
    <PageHeader
      title="Submit a claim"
      description="For treatment the member has already paid for. The claim waits as Pending until someone reviews it."
      back={{ to: '/claims', label: 'All claims' }}
    />
  )

  if (settings.isError || members.isError) {
    return (
      <>
        {header}
        <Card>
          <ErrorState
            error={settings.error ?? members.error}
            subject="the form"
            onRetry={() => {
              void settings.refetch()
              void members.refetch()
            }}
          />
        </Card>
      </>
    )
  }

  if (!settings.data || !members.data) {
    return (
      <>
        {header}
        <Card>
          <LoadingRegion label="Loading the form">
            <CardBody className="space-y-6">
              {Array.from({ length: 4 }, (_, index) => (
                <div key={index} className="space-y-2">
                  <Skeleton className="h-4 w-32" />
                  <Skeleton className="h-11 w-full rounded-lg" />
                </div>
              ))}
            </CardBody>
          </LoadingRegion>
        </Card>
      </>
    )
  }

  return (
    <>
      {header}
      <ClaimForm
        members={members.data}
        providers={providers.data ?? []}
        today={settings.data.today}
        initialMemberId={searchParams.get('member') ?? undefined}
        submitting={submitClaim.isPending}
        onSubmit={handleSubmit}
      />
    </>
  )
}
