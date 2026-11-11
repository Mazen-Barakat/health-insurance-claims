import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { fetchMember, fetchMembers } from '@/api/members'
import { queryKeys } from '@/api/queryKeys'

/**
 * All members with their coverage, optionally filtered by name or member number.
 * The previous result stays on screen while a new search loads.
 */
export function useMembers(search = '') {
  return useQuery({
    queryKey: queryKeys.members.list(search),
    queryFn: () => fetchMembers(search || undefined),
    placeholderData: keepPreviousData,
  })
}

/**
 * One member with every policy they hold.
 */
export function useMember(memberId: number) {
  return useQuery({
    queryKey: queryKeys.members.detail(memberId),
    queryFn: () => fetchMember(memberId),
    enabled: Number.isInteger(memberId) && memberId > 0,
  })
}
