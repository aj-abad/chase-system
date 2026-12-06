import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { CashierSwitching } from '../types/cashier-switching'

export function useCashierSwitchingQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<CashierSwitching>({
    queryKey: ['cashier-switchings', resolvedId],
    queryFn: () => $api<CashierSwitching>(`/cashier-switchings/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
