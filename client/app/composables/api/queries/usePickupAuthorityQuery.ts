import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { PickupAuthority } from '../types/pickup-authority'

export function usePickupAuthorityQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<PickupAuthority>({
    queryKey: ['pickup-authorities', resolvedId],
    queryFn: () => $api<PickupAuthority>(`/pickup-authorities/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
