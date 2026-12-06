import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'

export function useTransferInQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<any>({
    queryKey: ['transfer-ins', resolvedId],
    queryFn: () => $api<any>(`/transfer-ins/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
