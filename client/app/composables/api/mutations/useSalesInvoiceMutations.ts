import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { CreateResponse } from '~/composables/api/types/common'
import type { SalesInvoicePayload } from '../types/sales-invoice'

export function useSalesInvoiceMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'sales-invoices'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['sales-invoices', String(id)] })
  }

  const createFromWrrMutation = useMutation({
    mutationFn: (wrrId: number | string) =>
      $api<CreateResponse>(`/sales-invoices/from-wrr/${wrrId}`, { method: 'POST' }),
    onSuccess: () => invalidate(),
  })

  return {
    ...useDocumentMutations<SalesInvoicePayload>({ endpoint: 'sales-invoices' }),
    createFromWrr: createFromWrrMutation.mutateAsync,
    isCreatingFromWrr: createFromWrrMutation.isPending,
    createFromWrrError: createFromWrrMutation.error,
  }
}
