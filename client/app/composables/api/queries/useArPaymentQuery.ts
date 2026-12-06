import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { ArPayment } from '../types/ar-payment'

export function useArPaymentQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<ArPayment>({
    queryKey: ['ar-payments', resolvedId],
    queryFn: () => $api<ArPayment>(`/ar-payments/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
