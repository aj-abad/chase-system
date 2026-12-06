import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { ArPaymentCreatePayload } from '../types/ar-payment'

/** One cheque-to-invoice allocation on a collection (legacy ARPCHK). */
export interface ChequeAssignmentPayload {
  cheque_id: number
  ar_payment_item_id: number
  amount: number
}

/**
 * AR payment mutations. Beyond the document lifecycle: the Verify Payment gate
 * (a collection cannot post until a second person has checked the batch) and
 * the cheque assignment, which replaces the whole set for the collection.
 */
export function useArPaymentMutations() {
  const base = useDocumentMutations<ArPaymentCreatePayload>({ endpoint: 'ar-payments' })

  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'ar-payments'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['ar-payments', String(id)] })
  }

  const verifyMutation = useMutation({
    mutationFn: (id: number | string) => $api(`/ar-payments/${id}/verify`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  const unverifyMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason?: string }) =>
      $api(`/ar-payments/${id}/unverify`, { method: 'POST', body: { reason } }),
    onSuccess: (_, vars) => invalidate(vars.id),
  })

  const assignChequesMutation = useMutation({
    mutationFn: ({ id, assignments }: { id: number | string; assignments: ChequeAssignmentPayload[] }) =>
      $api(`/ar-payments/${id}/cheque-assignments`, { method: 'PUT', body: { assignments } }),
    onSuccess: (_, vars) => {
      invalidate(vars.id)
      queryClient.invalidateQueries({ queryKey: ['ar-payments', String(vars.id), 'assignable-cheques'] })
      // The register's applied amounts moved with the assignment.
      queryClient.invalidateQueries({ queryKey: ['crud', 'cheques'] })
    },
  })

  return {
    ...base,
    verify: verifyMutation.mutateAsync,
    isVerifying: verifyMutation.isPending,
    unverify: unverifyMutation.mutateAsync,
    assignCheques: assignChequesMutation.mutateAsync,
    isAssigning: assignChequesMutation.isPending,
  }
}
