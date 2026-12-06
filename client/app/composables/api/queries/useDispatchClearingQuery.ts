import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { DispatchClearing } from '../types/dispatch-clearing'

export function useDispatchClearingQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<DispatchClearing>({
    queryKey: ['dispatch-clearings', resolvedId],
    queryFn: () => $api<DispatchClearing>(`/dispatch-clearings/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
