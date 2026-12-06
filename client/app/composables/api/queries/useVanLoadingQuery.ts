import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { VanLoading } from '../types/van-loading'

export function useVanLoadingQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<VanLoading>({
    queryKey: ['van-loadings', resolvedId],
    queryFn: () => $api<VanLoading>(`/van-loadings/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
