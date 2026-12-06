import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { CashierDeposit } from '../types/cashier-deposit'

export function useCashierDepositQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<CashierDeposit>({
    queryKey: ['cashier-deposits', resolvedId],
    queryFn: () => $api<CashierDeposit>(`/cashier-deposits/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
