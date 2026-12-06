import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { UserDetail } from '../types/rbac'

/** A single user with their overrides and effective abilities. Requires `users.view`. */
export function useUser(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)

  return useQuery<UserDetail>({
    queryKey: ['users', resolvedId],
    queryFn: () => $api<UserDetail>(`/users/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
