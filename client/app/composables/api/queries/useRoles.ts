import { useQuery } from '@tanstack/vue-query'
import type { Role } from '../types/rbac'

/** All roles with their permission keys and user counts. Requires `roles.view`. */
export function useRoles() {
  const { $api } = useNuxtApp()

  return useQuery<Role[]>({
    queryKey: ['roles'],
    queryFn: () => $api<Role[]>('/roles'),
  })
}
