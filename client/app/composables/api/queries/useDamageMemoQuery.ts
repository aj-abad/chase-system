import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'

export function useDamageMemoQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<any>({
    queryKey: ['damage-memos', resolvedId],
    queryFn: () => $api<any>(`/damage-memos/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
