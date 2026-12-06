import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import { toValue } from 'vue'
import type { Remittance } from '../types/remittance'

export function useAvailableRemittancesQuery(enabled: MaybeRef<boolean> = true) {
  const { $api } = useNuxtApp()
  const { idFor } = useDocStatuses()
  const resolvedEnabled = computed(() => toValue(enabled))
  const postedId = computed(() => idFor('POSTED'))

  return useQuery<Remittance[]>({
    queryKey: ['remittances', 'available', postedId],
    queryFn: () =>
      $api<{ data: Remittance[] }>(`/remittances?doc_status_id=${postedId.value}&deposit_tag=false&per_page=500`).then(r => r.data),
    enabled: computed(() => resolvedEnabled.value && postedId.value != null),
  })
}
