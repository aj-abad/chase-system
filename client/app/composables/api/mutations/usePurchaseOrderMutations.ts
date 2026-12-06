import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { PurchaseOrderPayload } from '~/composables/api/types/purchase-order'

/** A line the Suggested P.O. endpoint proposes; the buyer edits before ordering. */
export interface SuggestedPoLine {
  item_id: number
  item_code: string
  item_description: string
  uom: string
  conversion: number
  stocks: number
  stock_reorder_point: number
  order_minimum: number
  qty: number
  po_unit_cost: number
  supplier_id: number
}

export function usePurchaseOrderMutations() {
  const base = useDocumentMutations<PurchaseOrderPayload>({
    endpoint: 'purchase-orders',
  })

  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'purchase-orders'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['purchase-orders', String(id)] })
  }

  /** Close a PO the buyer is done with — fully received, or the balance abandoned. */
  const closeMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/purchase-orders/${id}/close`, { method: 'POST', body: { closed_reason: reason } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const reopenMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/purchase-orders/${id}/reopen`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  return {
    ...base,
    close: closeMutation.mutateAsync,
    reopen: reopenMutation.mutateAsync,
  }
}
