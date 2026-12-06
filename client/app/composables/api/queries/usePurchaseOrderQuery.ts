import { useQuery } from '@tanstack/vue-query'
import type { PurchaseOrder } from '~/composables/api/types/purchase-order'

export function usePurchaseOrderQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)

  return useQuery<PurchaseOrder>({
    queryKey: ['purchase-orders', resolvedId],
    queryFn: () => $api<PurchaseOrder>(`/purchase-orders/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
