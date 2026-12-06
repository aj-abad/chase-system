import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { CreditNote } from '../types/credit-note'

export function useCreditNoteQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<CreditNote>({
    queryKey: ['credit-notes', resolvedId],
    queryFn: () => $api<CreditNote>(`/credit-notes/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
