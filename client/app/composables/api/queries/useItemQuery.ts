import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { Item } from '../types/item'

export function useItemQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<Item>({
    queryKey: ['items', resolvedId],
    queryFn: () => $api<Item>(`/items/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
