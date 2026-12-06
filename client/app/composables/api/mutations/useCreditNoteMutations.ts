import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { CreditNotePayload } from '../types/credit-note'

export function useCreditNoteMutations() {
  const base = useDocumentMutations<CreditNotePayload>({ endpoint: 'credit-notes' })
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  // Reprint bumps the printed_copy counter without changing status. Not part of
  // the generic document mutation set, so it's added here. Same invalidation
  // keys as the base.
  const reprintMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/credit-notes/${id}/reprint`, { method: 'POST' }),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ['crud', 'credit-notes'] })
      queryClient.invalidateQueries({ queryKey: ['credit-notes', String(id)] })
    },
  })

  return {
    ...base,
    reprint: reprintMutation.mutateAsync,
    isReprinting: reprintMutation.isPending,
    reprintError: reprintMutation.error,
  }
}
