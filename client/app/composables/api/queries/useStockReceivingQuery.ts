import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { StockReceiving } from '../types/stock-receiving'

export function useStockReceivingQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<StockReceiving>({
    queryKey: ['stock-receivings', resolvedId],
    queryFn: () => $api<StockReceiving>(`/stock-receivings/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
