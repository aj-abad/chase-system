import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { CreateResponse } from '~/composables/api/types/common'
import type { StockReceivingPayload } from '../types/stock-receiving'

export function useStockReceivingMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'stock-receivings'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['stock-receivings', String(id)] })
  }

  const createFromPoMutation = useMutation({
    mutationFn: (poId: number | string) =>
      $api<CreateResponse>(`/stock-receivings/from-po/${poId}`, { method: 'POST' }),
    onSuccess: () => invalidate(),
  })

  return {
    ...useDocumentMutations<StockReceivingPayload>({ endpoint: 'stock-receivings' }),
    createFromPo: createFromPoMutation.mutateAsync,
    isCreatingFromPo: createFromPoMutation.isPending,
    createFromPoError: createFromPoMutation.error,
  }
}
