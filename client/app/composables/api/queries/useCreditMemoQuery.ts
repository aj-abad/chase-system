import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { CreditMemo } from '../types/credit-memo'

export function useCreditMemoQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<CreditMemo>({
    queryKey: ['credit-memos', resolvedId],
    queryFn: () => $api<CreditMemo>(`/credit-memos/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
