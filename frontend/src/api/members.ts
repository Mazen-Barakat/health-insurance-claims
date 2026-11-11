import { http } from '@/api/client'
import type { Member } from '@/types/api'

/**
 * Fetch all members with their coverage, optionally filtered by name or member number.
 */
export async function fetchMembers(search?: string): Promise<Member[]> {
  const { data } = await http.get<{ data: Member[] }>('/members', {
    params: search ? { search } : undefined,
  })

  return data.data
}

/**
 * Fetch one member with every policy they hold.
 */
export async function fetchMember(memberId: number): Promise<Member> {
  const { data } = await http.get<{ data: Member }>(`/members/${memberId}`)

  return data.data
}
