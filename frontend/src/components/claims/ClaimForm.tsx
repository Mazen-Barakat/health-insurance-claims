import { useEffect, useMemo } from 'react'
import { Link } from 'react-router-dom'
import { useForm, useWatch, type UseFormSetError } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { Building2, Info, Send } from 'lucide-react'
import { CoverageSummary } from '@/components/claims/CoverageSummary'
import { PossibleDuplicatesNotice } from '@/components/claims/PossibleDuplicatesNotice'
import { Alert } from '@/components/ui/Alert'
import { Button } from '@/components/ui/Button'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card, CardBody, CardHeader } from '@/components/ui/Card'
import { Field, Input, Select } from '@/components/ui/Field'
import { fieldDescriptionId } from '@/components/ui/fieldIds'
import { usePossibleDuplicates } from '@/hooks/usePossibleDuplicates'
import { useFormatters } from '@/hooks/useSettings'
import { amountStanding, claimFormSchema, policyCovering, type ClaimFormValues } from '@/schemas/claimForm'
import type { HealthcareProvider, Member } from '@/types/api'
import { formatDate } from '@/utils/format'
import { compareAmounts, subtractAmounts } from '@/utils/money'

export interface ClaimFormProps {
  /** Members to choose from. */
  members: Member[]
  /** Known providers, offered as suggestions. */
  providers: HealthcareProvider[]
  /** Today's business date: the latest allowed treatment date. */
  today: string
  /** Member to preselect, e.g. when arriving from a member's page. */
  initialMemberId?: string
  /** The claim is being saved. */
  submitting: boolean
  /** Called with valid values. `setError` places server errors on their fields. */
  onSubmit: (values: ClaimFormValues, setError: UseFormSetError<ClaimFormValues>) => Promise<void>
}

/**
 * The claim form and, beside it, the coverage of the member it is for.
 *
 * Input is checked as the user types. The side panel shows the benefit left
 * on the policy the claim will use, and a notice appears when the amount
 * uses most of it or more than all of it. A large amount never blocks
 * submission: whether it can be approved is decided at review.
 */
export function ClaimForm({ members, providers, today, initialMemberId, submitting, onSubmit }: ClaimFormProps) {
  const { money, currency } = useFormatters()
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

  useEffect(() => {
    if (initialMemberId && members.some((member) => String(member.id) === initialMemberId)) {
      setValue('member_id', initialMemberId, { shouldValidate: true })
    }
  }, [initialMemberId, members, setValue])

  const [memberId, providerName, treatmentDate, amount] = useWatch({
    control,
    name: ['member_id', 'provider_name', 'treatment_date', 'amount'],
  })
  const member = members.find((item) => String(item.id) === memberId)

  // The policy the claim will use: the one covering the treatment date, or
  // the current policy until a date is entered.
  const coveringPolicy = member && treatmentDate ? policyCovering(member.policies, treatmentDate) : undefined
  const policy = treatmentDate ? coveringPolicy : (member?.current_policy ?? undefined)
  const dateOutsideCoverage = Boolean(member && treatmentDate && !errors.treatment_date && !coveringPolicy)
  const standing = policy && !errors.amount ? amountStanding(amount, policy.remaining_benefit) : null

  // Look for an identical earlier claim once the form holds a complete, valid claim.
  const complete =
    coveringPolicy !== undefined &&
    schema.safeParse({ member_id: memberId, provider_name: providerName, treatment_date: treatmentDate, amount })
      .success
  const duplicates = usePossibleDuplicates(
    complete
      ? {
          member_id: Number(memberId),
          provider_name: providerName.trim(),
          treatment_date: treatmentDate,
          amount: amount.trim(),
        }
      : null,
  )

  return (
    <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
      <Card>
        <CardHeader title="Claim details" description="All fields are required." />
        <form onSubmit={handleSubmit((values) => onSubmit(values, setError))} noValidate>
          <CardBody className="space-y-6">
            <Field htmlFor="member_id" label="Member" required error={errors.member_id?.message}>
              <Select
                id="member_id"
                aria-invalid={Boolean(errors.member_id)}
                aria-describedby={fieldDescriptionId('member_id')}
                {...register('member_id')}
              >
                <option value="">Choose a member</option>
                {members.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.full_name} ({item.member_number}){item.current_policy ? '' : ', not covered today'}
                  </option>
                ))}
              </Select>
            </Field>

            <Field
              htmlFor="provider_name"
              label="Healthcare provider"
              required
              error={errors.provider_name?.message}
              hint="Where the treatment took place. Pick from the list or type a new name."
            >
              <Input
                id="provider_name"
                list="provider-suggestions"
                autoComplete="off"
                placeholder="For example, Cairo Medical Center"
                maxLength={255}
                leading={<Building2 className="h-4 w-4" aria-hidden="true" />}
                aria-invalid={Boolean(errors.provider_name)}
                aria-describedby={fieldDescriptionId('provider_name')}
                {...register('provider_name')}
              />
              <datalist id="provider-suggestions">
                {providers.map((provider) => (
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
                  (dateOutsideCoverage ? "The member wasn't covered on this date." : undefined)
                }
                hint={`A day within the member's coverage, up to today (${formatDate(today)}).`}
              >
                <Input
                  id="treatment_date"
                  type="date"
                  max={today}
                  aria-invalid={Boolean(errors.treatment_date) || dateOutsideCoverage}
                  aria-describedby={fieldDescriptionId('treatment_date')}
                  {...register('treatment_date')}
                />
              </Field>

              <Field
                htmlFor="amount"
                label="Amount paid"
                required
                error={errors.amount?.message}
                hint="For example 1250 or 1250.50."
              >
                <Input
                  id="amount"
                  inputMode="decimal"
                  autoComplete="off"
                  placeholder="0.00"
                  trailing={currency}
                  className="tabular"
                  aria-invalid={Boolean(errors.amount)}
                  aria-describedby={fieldDescriptionId('amount')}
                  {...register('amount')}
                />
              </Field>
            </div>

            {complete && <PossibleDuplicatesNotice duplicates={duplicates.data ?? []} context="form" />}

            {standing === 'exceeds' && policy && (
              <Alert tone="warning" title="More than the benefit left">
                Only {money(policy.remaining_benefit)} is left on this policy, which is{' '}
                {money(subtractAmounts(amount, policy.remaining_benefit))} less than this claim. You can still submit
                it, but it can't be approved, so the reviewer will need to reject it.
              </Alert>
            )}
            {standing === 'near' && policy && (
              <Alert
                tone="info"
                title={
                  compareAmounts(amount, policy.remaining_benefit) === 0
                    ? 'This uses all of the benefit left'
                    : 'This uses most of the benefit left'
                }
              >
                {compareAmounts(amount, policy.remaining_benefit) === 0
                  ? 'If it is approved, nothing will be left on this policy.'
                  : `If it is approved, ${money(subtractAmounts(policy.remaining_benefit, amount))} will be left on this policy.`}
              </Alert>
            )}

            <p className="flex items-start gap-2 text-sm text-ink-500">
              <Info className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
              Submitting doesn't use up any benefit. Only approved claims do.
            </p>
          </CardBody>

          <div className="flex flex-col-reverse gap-3 rounded-b-2xl border-t border-ink-100 bg-ink-50 px-6 py-4 sm:flex-row sm:justify-end">
            <Link to="/claims" className={buttonClasses('secondary')}>
              Cancel
            </Link>
            <Button type="submit" loading={submitting} icon={<Send className="h-4 w-4" aria-hidden="true" />}>
              Submit claim
            </Button>
          </div>
        </form>
      </Card>

      <aside aria-label="Coverage of the chosen member" className="xl:sticky xl:top-8 xl:self-start">
        <CoverageSummary member={member} policy={policy} />
      </aside>
    </div>
  )
}
