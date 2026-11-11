import { useEffect, useMemo } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useForm, useWatch } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { toast } from 'sonner'
import { Building2, FilePlus2, Info, Send } from 'lucide-react'
import { isApiError } from '@/api/client'
import {
  amountStanding,
  claimFormSchema,
  policyCovering,
  type ClaimFormValues,
} from '@/components/claims/claimFormSchema'
import { CoverageSummary } from '@/components/claims/CoverageSummary'
import { PageHeader } from '@/components/layout/PageHeader'
import { Alert } from '@/components/ui/Alert'
import { Button } from '@/components/ui/Button'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { ErrorState } from '@/components/ui/ErrorState'
import { Field, Input, Select } from '@/components/ui/Field'
import { fieldDescriptionId } from '@/components/ui/fieldIds'
import { LoadingRegion, Skeleton } from '@/components/ui/Skeleton'
import { useProviders } from '@/hooks/useClaims'
import { useSubmitClaim } from '@/hooks/useClaimMutations'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { useMembers } from '@/hooks/useMembers'
import { useFormatters, useSettings } from '@/hooks/useSettings'
import { formatDate } from '@/utils/format'
import { subtractAmounts } from '@/utils/money'

/** Form field names, in the order they appear. */
const FIELDS: (keyof ClaimFormValues)[] = ['member_id', 'provider_name', 'treatment_date', 'amount']

/**
 * Submit a claim: member, healthcare provider, treatment date and requested
 * amount. Every new claim starts as Pending.
 *
 * Input is validated as the user types. The coverage panel shows the
 * benefit left on the policy the claim will draw on, and a warning appears
 * when the amount approaches or exceeds it. Exceeding it does not block
 * submission: approval is judged later, at review time.
 */
export function SubmitClaimPage() {
  useDocumentTitle('Submit a claim')

  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const { money } = useFormatters()
  const {
    data: settings,
    isPending: settingsPending,
    isError: settingsFailed,
    error: settingsError,
    refetch,
  } = useSettings()
  const { data: members, isPending: membersPending } = useMembers()
  const { data: providers } = useProviders()
  const submitClaim = useSubmitClaim()

  const today = settings?.today ?? ''
  const schema = useMemo(() => claimFormSchema(today), [today])

  const {
    register,
    handleSubmit,
    control,
    setError,
    setValue,
    formState: { errors },
  } = useForm<ClaimFormValues>({
    resolver: zodResolver(schema),
    mode: 'onTouched',
    defaultValues: { member_id: '', provider_name: '', treatment_date: '', amount: '' },
  })

  // Preselect the member when arriving from a member's page (?member=12).
  const preselected = searchParams.get('member')
  useEffect(() => {
    if (preselected && members?.some((member) => String(member.id) === preselected)) {
      setValue('member_id', preselected, { shouldValidate: true })
    }
  }, [preselected, members, setValue])

  const [memberId, treatmentDate, amount] = useWatch({ control, name: ['member_id', 'treatment_date', 'amount'] })
  const member = members?.find((item) => String(item.id) === memberId)

  // The policy the claim will draw on: the one covering the treatment date,
  // or the current policy while no date has been entered.
  const coveringPolicy = member && treatmentDate ? policyCovering(member.policies, treatmentDate) : undefined
  const panelPolicy = treatmentDate ? coveringPolicy : (member?.current_policy ?? undefined)
  const dateOutsideCoverage = Boolean(member && treatmentDate && !errors.treatment_date && !coveringPolicy)
  const standing = panelPolicy && !errors.amount ? amountStanding(amount, panelPolicy.remaining_benefit) : null

  async function onSubmit(values: ClaimFormValues) {
    try {
      const claim = await submitClaim.mutateAsync({
        member_id: Number(values.member_id),
        provider_name: values.provider_name.trim(),
        treatment_date: values.treatment_date,
        amount: values.amount.trim(),
      })

      toast.success(`Claim ${claim.reference} submitted`, {
        description: `${money(claim.amount)} for ${claim.member.full_name} is now pending review.`,
      })
      navigate(`/claims/${claim.id}`)
    } catch (error) {
      if (isApiError(error) && Object.keys(error.fieldErrors).length > 0) {
        // Show server-side rule violations next to the field they concern.
        for (const [field, messages] of Object.entries(error.fieldErrors)) {
          if (FIELDS.includes(field as keyof ClaimFormValues)) {
            setError(field as keyof ClaimFormValues, { type: 'server', message: messages[0] }, { shouldFocus: true })
          }
        }
        toast.error('The claim was not submitted', { description: error.message })
      } else {
        toast.error('The claim was not submitted', {
          description: isApiError(error) ? error.message : 'Please try again.',
        })
      }
    }
  }

  if (settingsFailed) {
    return (
      <>
        <PageHeader title="Submit a claim" back={{ to: '/claims', label: 'All claims' }} />
        <Card>
          <ErrorState error={settingsError} subject="the form" onRetry={() => void refetch()} />
        </Card>
      </>
    )
  }

  return (
    <>
      <PageHeader
        title="Submit a claim"
        description="Record a request to reimburse treatment the member has already paid for. New claims start as Pending and are reviewed separately."
        back={{ to: '/claims', label: 'All claims' }}
      />

      <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <Card>
          <CardHeader
            icon={<FilePlus2 className="h-5 w-5" aria-hidden="true" />}
            title="Claim details"
            description="All fields are required."
          />
          {settingsPending || membersPending ? (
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
          ) : (
            <form onSubmit={handleSubmit(onSubmit)} noValidate>
              <CardBody className="space-y-6">
                <Field
                  htmlFor="member_id"
                  label="Member"
                  required
                  error={errors.member_id?.message}
                  hint="The insured person requesting reimbursement."
                >
                  <Select
                    id="member_id"
                    aria-invalid={Boolean(errors.member_id)}
                    aria-describedby={fieldDescriptionId('member_id')}
                    {...register('member_id')}
                  >
                    <option value="">Select a member</option>
                    {members?.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.member_number} · {item.full_name}
                        {item.current_policy ? '' : ' (no active coverage)'}
                      </option>
                    ))}
                  </Select>
                </Field>

                <Field
                  htmlFor="provider_name"
                  label="Healthcare provider"
                  required
                  error={errors.provider_name?.message}
                  hint="The clinic, hospital or organisation that gave the treatment. Pick a suggestion or type a new name."
                >
                  <Input
                    id="provider_name"
                    list="provider-suggestions"
                    autoComplete="off"
                    placeholder="e.g. Cairo Medical Center"
                    maxLength={255}
                    leading={<Building2 className="h-4 w-4" aria-hidden="true" />}
                    aria-invalid={Boolean(errors.provider_name)}
                    aria-describedby={fieldDescriptionId('provider_name')}
                    {...register('provider_name')}
                  />
                  <datalist id="provider-suggestions">
                    {providers?.map((provider) => (
                      <option key={provider.id} value={provider.name} />
                    ))}
                  </datalist>
                </Field>

                <div className="grid gap-6 md:grid-cols-2">
                  <Field
                    htmlFor="treatment_date"
                    label="Treatment date"
                    required
                    error={
                      errors.treatment_date?.message ??
                      (dateOutsideCoverage ? "This date is outside the member's coverage period." : undefined)
                    }
                    hint={`Must be within the member's coverage and not after today (${today ? formatDate(today) : 'loading'}).`}
                  >
                    <Input
                      id="treatment_date"
                      type="date"
                      max={today || undefined}
                      aria-invalid={Boolean(errors.treatment_date) || dateOutsideCoverage}
                      aria-describedby={fieldDescriptionId('treatment_date')}
                      {...register('treatment_date')}
                    />
                  </Field>

                  <Field
                    htmlFor="amount"
                    label="Requested amount"
                    required
                    error={errors.amount?.message}
                    hint="Greater than zero, with at most two decimal places."
                  >
                    <Input
                      id="amount"
                      inputMode="decimal"
                      autoComplete="off"
                      placeholder="0.00"
                      trailing={settings?.currency}
                      className="tabular"
                      aria-invalid={Boolean(errors.amount)}
                      aria-describedby={fieldDescriptionId('amount')}
                      {...register('amount')}
                    />
                  </Field>
                </div>

                {standing === 'exceeds' && panelPolicy && (
                  <Alert tone="warning" title="This amount exceeds the remaining benefit">
                    The policy has {money(panelPolicy.remaining_benefit)} left, which is{' '}
                    {money(subtractAmounts(amount, panelPolicy.remaining_benefit))} short. You can still submit the
                    claim, but it cannot be approved unless enough benefit is available at review time; the reviewer can
                    reject it with a reason.
                  </Alert>
                )}
                {standing === 'near' && panelPolicy && (
                  <Alert tone="info" title="This claim uses most of the remaining benefit">
                    If approved, {money(subtractAmounts(panelPolicy.remaining_benefit, amount))} of the{' '}
                    {money(panelPolicy.remaining_benefit)} remaining will be left on this policy.
                  </Alert>
                )}

                <p className="flex items-start gap-2 text-sm text-ink-500">
                  <Info className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                  Submitting does not change the remaining benefit. It is reduced only when the claim is approved.
                </p>
              </CardBody>

              <div className="flex flex-col-reverse gap-3 rounded-b-2xl border-t border-ink-100 bg-ink-50/70 px-6 py-4 sm:flex-row sm:justify-end">
                <Link to="/claims" className={buttonClasses('secondary')}>
                  Cancel
                </Link>
                <Button
                  type="submit"
                  loading={submitClaim.isPending}
                  icon={<Send className="h-4 w-4" aria-hidden="true" />}
                >
                  Submit claim
                </Button>
              </div>
            </form>
          )}
        </Card>

        <aside aria-label="Coverage of the selected member" className="xl:sticky xl:top-8 xl:self-start">
          <CoverageSummary member={member} policy={panelPolicy} />
        </aside>
      </div>
    </>
  )
}
