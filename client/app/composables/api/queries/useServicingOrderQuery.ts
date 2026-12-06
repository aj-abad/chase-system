import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { ServicingOrderResponse } from '../types/servicing-order'

/** Detail fetch — the API returns `{ order, summary }`. */
export function useServicingOrderQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<ServicingOrderResponse>({
    queryKey: ['servicing-orders', resolvedId],
    queryFn: () => $api<ServicingOrderResponse>(`/servicing-orders/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
