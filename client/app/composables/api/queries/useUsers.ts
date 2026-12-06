import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import type { PaginatedResponse } from '../types/common'
import type { UserListItem, UserListParams } from '../types/rbac'

/** Paginated users list with search / role / active filters. Requires `users.view`. */
export function useUsers(params: Ref<UserListParams>) {
  const { $api } = useNuxtApp()

  const queryKey = computed(() => ['users', 'list', JSON.stringify(params.value)])

  return useQuery<PaginatedResponse<UserListItem>>({
    queryKey,
    queryFn: () => {
      const query = new URLSearchParams()
      for (const [key, value] of Object.entries(params.value)) {
        if (value !== undefined && value !== null && value !== '') {
          query.set(key, String(value))
        }
      }
      return $api<PaginatedResponse<UserListItem>>(`/users?${query.toString()}`)
    },
    placeholderData: keepPreviousData,
  })
}
