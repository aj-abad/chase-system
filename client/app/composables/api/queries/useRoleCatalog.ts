import { useQuery } from '@tanstack/vue-query'
import type { RbacCatalog } from '../types/rbac'

/** The permission catalog (groups → resources → actions). Requires `roles.view`. */
export function useRoleCatalog() {
  const { $api } = useNuxtApp()

  return useQuery<RbacCatalog>({
    queryKey: ['rbac', 'catalog'],
    queryFn: () => $api<RbacCatalog>('/rbac/catalog'),
    staleTime: 5 * 60 * 1000,
  })
}
