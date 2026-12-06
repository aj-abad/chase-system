import { useMutation, useQueryClient } from '@tanstack/vue-query'

/** One editable line of a WRR document's Invoice Item List. */
export interface WrrLinePayload {
  item_code: string
  qty: number
  uom: string
  price: number
  location?: string | null
  transaction_type?: string | null
  discount_charge?: string | null
  discount_1?: number
  discount_2?: number
  discount_3?: number
  discount_additional?: number
}

/**
 * WRR mutations. The lifecycle verbs come from useDocumentMutations; the two
 * additions are the Invoice Item List save and the ledger-entry delete, both of
 * which only apply while the release is still OPEN.
 */
export function useWarehouseManifestMutations() {
  const base = useDocumentMutations({ endpoint: 'warehouse-manifests' })

  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'warehouse-manifests'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['warehouse-manifests', String(id)] })
  }

  /** Full-replace one document's lines — the grid saves the whole set, as legacy did. */
  const saveLinesMutation = useMutation({
    mutationFn: ({ id, documentId, lines }: { id: number | string; documentId: number; lines: WrrLinePayload[] }) =>
      $api(`/warehouse-manifests/${id}/documents/${documentId}/lines`, {
        method: 'PUT',
        body: { lines },
      }),
    onSuccess: (_, vars) => invalidate(vars.id),
  })

  const removeMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/warehouse-manifests/${id}`, { method: 'DELETE' }),
    onSuccess: () => invalidate(),
  })

  return {
    ...base,
    saveLines: saveLinesMutation.mutateAsync,
    isSavingLines: saveLinesMutation.isPending,
    remove: removeMutation.mutateAsync,
  }
}
