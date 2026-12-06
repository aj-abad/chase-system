import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { ArLedgerCreatePayload, ArLedgerUpdatePayload, ArLedgerPaymentPayload } from '../types/ar-ledger'

export function useArLedgerMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'ar-ledgers'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['ar-ledgers', String(id)] })
  }

  const payLineMutation = useMutation({
    mutationFn: ({ id, lineId, payload }: { id: number | string; lineId: number | string; payload: ArLedgerPaymentPayload }) =>
      $api(`/ar-ledgers/${id}/lines/${lineId}/pay`, { method: 'POST', body: payload }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  return {
    ...useDocumentMutations<ArLedgerCreatePayload | ArLedgerUpdatePayload>({ endpoint: 'ar-ledgers' }),
    payLine: payLineMutation.mutateAsync,
    isPayingLine: payLineMutation.isPending,
    payLineError: payLineMutation.error,
  }
}
