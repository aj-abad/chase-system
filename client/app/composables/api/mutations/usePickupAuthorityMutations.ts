import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { PickupAuthorityPayload } from '../types/pickup-authority'

export function usePickupAuthorityMutations() {
  const base = useDocumentMutations<PickupAuthorityPayload>({ endpoint: 'pickup-authorities' })
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  // Memo claim (UNCLAIMED → CLAIMED). Not part of the generic document
  // mutation set, so it's added here. Same invalidation keys as the base.
  const claimMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/pickup-authorities/${id}/claim`, { method: 'POST' }),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ['crud', 'pickup-authorities'] })
      queryClient.invalidateQueries({ queryKey: ['pickup-authorities', String(id)] })
    },
  })

  return {
    ...base,
    claim: claimMutation.mutateAsync,
    isClaiming: claimMutation.isPending,
    claimError: claimMutation.error,
  }
}
