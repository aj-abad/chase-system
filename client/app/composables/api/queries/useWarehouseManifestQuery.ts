import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { WarehouseManifest } from '../types/warehouse-manifest'

export function useWarehouseManifestQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<WarehouseManifest>({
    queryKey: ['warehouse-manifests', resolvedId],
    queryFn: () => $api<WarehouseManifest>(`/warehouse-manifests/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
