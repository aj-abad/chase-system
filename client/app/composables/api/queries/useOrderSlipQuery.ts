import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { OrderSlip } from '../types/order-slip'

export function useOrderSlipQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<OrderSlip>({
    queryKey: ['order-slips', resolvedId],
    queryFn: () => $api<OrderSlip>(`/order-slips/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
