import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { toast } from 'sonner'
import { Download, FilePlus2, FileSearch, Inbox, Search, X } from 'lucide-react'
import { exportClaims } from '@/api/claims'
import { errorMessage } from '@/api/client'
import { ClaimsTable } from '@/components/claims/ClaimsTable'
import { StatusFilter } from '@/components/claims/StatusFilter'
import { PageHeader } from '@/components/layout/PageHeader'
import { Button } from '@/components/ui/Button'
import { buttonClasses } from '@/components/ui/buttonClasses'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { ErrorState } from '@/components/ui/ErrorState'
import { Input, Select } from '@/components/ui/Field'
import { Pagination } from '@/components/ui/Pagination'
import { useClaimListParams } from '@/hooks/useClaimListParams'
import { useClaims } from '@/hooks/useClaims'
import { useDebouncedValue } from '@/hooks/useDebouncedValue'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'
import { IMAGES, PAGE_SIZES, STATUS_LABELS } from '@/utils/constants'

/**
 * Find and review claims: search by member number, filter by status, sort
 * by any column, page through results, and export the filtered list as CSV.
 */
export function ClaimsPage() {
  useDocumentTitle('Claims')

  const { params, update, clearFilters } = useClaimListParams()
  const { data, isPending, isError, error, refetch, isPlaceholderData } = useClaims(params)

  // The search box is local so typing stays responsive; the address bar
  // (and therefore the request) follows once typing pauses.
  const [searchText, setSearchText] = useState(params.member_number ?? '')
  const debouncedSearch = useDebouncedValue(searchText.trim())

  useEffect(() => {
    if (debouncedSearch !== (params.member_number ?? '')) {
      update({ member_number: debouncedSearch || undefined })
    }
    // Only react to the user's typing, not to the address bar changing.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [debouncedSearch])

  // Keep the box in sync when the address changes from outside (back button, links).
  useEffect(() => {
    setSearchText(params.member_number ?? '')
  }, [params.member_number])

  const [exporting, setExporting] = useState(false)
  const filtered = Boolean(params.member_number || params.status)

  async function handleExport() {
    setExporting(true)
    try {
      const { blob, filename } = await exportClaims(params)
      const url = URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = filename
      link.click()
      URL.revokeObjectURL(url)
      toast.success('Export ready', { description: `${filename} has been downloaded.` })
    } catch (exportError) {
      toast.error('The export failed', { description: errorMessage(exportError) })
    } finally {
      setExporting(false)
    }
  }

  function resetFilters() {
    setSearchText('')
    clearFilters()
  }

  return (
    <>
      <PageHeader
        title="Claims"
        description="Search by member number, filter by status, and open a claim to approve or reject it."
        actions={
          <>
            <Button
              variant="secondary"
              loading={exporting}
              disabled={!data || data.meta.total === 0}
              icon={<Download className="h-4 w-4" aria-hidden="true" />}
              onClick={() => void handleExport()}
            >
              Export CSV
            </Button>
            <Link to="/claims/new" className={buttonClasses('primary')}>
              <FilePlus2 className="h-4 w-4" aria-hidden="true" />
              Submit a claim
            </Link>
          </>
        }
      />

      <Card>
        <div className="flex flex-col gap-4 border-b border-slate-100 px-6 py-5 xl:flex-row xl:items-center xl:justify-between">
          <div className="w-full xl:max-w-xs">
            <label htmlFor="claim-search" className="sr-only">
              Search by member number
            </label>
            <Input
              id="claim-search"
              type="search"
              autoComplete="off"
              placeholder="Search by member number"
              value={searchText}
              onChange={(event) => setSearchText(event.target.value)}
              leading={<Search className="h-4 w-4" aria-hidden="true" />}
            />
          </div>
          <div className="flex flex-wrap items-center gap-3">
            <StatusFilter value={params.status} onChange={(status) => update({ status })} />
            <label htmlFor="page-size" className="sr-only">
              Claims per page
            </label>
            <Select
              id="page-size"
              value={params.per_page}
              onChange={(event) => update({ per_page: Number(event.target.value) })}
              className="h-10 w-auto"
            >
              {PAGE_SIZES.map((size) => (
                <option key={size} value={size}>
                  {size} per page
                </option>
              ))}
            </Select>
          </div>
        </div>

        {isError ? (
          <ErrorState error={error} subject="claims" onRetry={() => void refetch()} />
        ) : (
          <>
            <ClaimsTable
              caption="Claims matching the current search and filters"
              claims={data?.data ?? []}
              loading={isPending}
              refreshing={isPlaceholderData}
              sort={params.sort}
              direction={params.direction}
              onSortChange={(sort, direction) => update({ sort, direction })}
              skeletonRows={params.per_page > 10 ? 10 : params.per_page}
              empty={
                filtered ? (
                  <EmptyState
                    icon={<FileSearch className="h-6 w-6" aria-hidden="true" />}
                    title="No claims match these filters"
                    description={
                      <>
                        {params.member_number && (
                          <>
                            No claims for member numbers containing{' '}
                            <span className="font-semibold text-slate-700">"{params.member_number}"</span>
                          </>
                        )}
                        {params.member_number && params.status && ' with status '}
                        {!params.member_number && params.status && 'No claims with status '}
                        {params.status && (
                          <span className="font-semibold text-slate-700">{STATUS_LABELS[params.status]}</span>
                        )}
                        . Try a different member number or status.
                      </>
                    }
                    action={
                      <Button
                        variant="secondary"
                        icon={<X className="h-4 w-4" aria-hidden="true" />}
                        onClick={resetFilters}
                      >
                        Clear filters
                      </Button>
                    }
                  />
                ) : (
                  <EmptyState
                    icon={<Inbox className="h-5 w-5" aria-hidden="true" />}
                    imageUrl={IMAGES.desk}
                    title="No claims yet"
                    description="Submitted claims appear here, ready for review. Start by recording a claim for a member."
                    action={
                      <Link to="/claims/new" className={buttonClasses('primary')}>
                        <FilePlus2 className="h-4 w-4" aria-hidden="true" />
                        Submit a claim
                      </Link>
                    }
                  />
                )
              }
            />
            {data && data.meta.total > 0 && (
              <Pagination
                meta={data.meta}
                onPageChange={(page) => update({ page })}
                itemLabel="claims"
                disabled={isPlaceholderData}
              />
            )}
          </>
        )}
      </Card>
    </>
  )
}
