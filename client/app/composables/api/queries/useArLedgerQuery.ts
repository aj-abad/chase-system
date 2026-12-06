import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { ArLedger } from '../types/ar-ledger'

export function useArLedgerQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<ArLedger>({
    queryKey: ['ar-ledgers', resolvedId],
    queryFn: () => $api<ArLedger>(`/ar-ledgers/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
