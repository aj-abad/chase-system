import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type {
  ServicingCompletePayload,
  ServicingOrderPayload,
  ServicingOrderResponse,
} from '../types/servicing-order'

/**
 * Supplier-servicing mutations. The detail endpoints return `{ order, summary }`
 * rather than a bare model, so this is hand-rolled rather than built on
 * useDocumentMutations.
 */
export function useServicingOrderMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'servicing-orders'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['servicing-orders', String(id)] })
  }

  const createMutation = useMutation({
    mutationFn: (payload: ServicingOrderPayload) =>
      $api<ServicingOrderResponse>('/servicing-orders', { method: 'POST', body: payload }),
    onSuccess: () => invalidate(),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: Partial<ServicingOrderPayload> }) =>
      $api<ServicingOrderResponse>(`/servicing-orders/${id}`, { method: 'PUT', body: payload }),
    onSuccess: (_, vars) => invalidate(vars.id),
  })

  const completeMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: ServicingCompletePayload }) =>
      $api<ServicingOrderResponse>(`/servicing-orders/${id}/complete`, { method: 'POST', body: payload }),
    onSuccess: (_, vars) => invalidate(vars.id),
  })

  const action = (verb: 'release' | 'post' | 'claim') =>
    useMutation({
      mutationFn: (id: number | string) =>
        $api(`/servicing-orders/${id}/${verb}`, { method: 'POST' }),
      onSuccess: (_, id) => invalidate(id),
    })

  const releaseMutation = action('release')
  const postMutation = action('post')
  const claimMutation = action('claim')

  const cancelMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/servicing-orders/${id}/cancel`, { method: 'POST', body: { cancelled_reason: reason } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const unpostMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/servicing-orders/${id}/unpost`, { method: 'POST', body: { unposted_reason: reason } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const removeMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/servicing-orders/${id}`, { method: 'DELETE' }),
    onSuccess: () => invalidate(),
  })

  return {
    create: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    update: updateMutation.mutateAsync,
    complete: completeMutation.mutateAsync,
    isCompleting: completeMutation.isPending,
    release: releaseMutation.mutateAsync,
    post: postMutation.mutateAsync,
    claim: claimMutation.mutateAsync,
    cancel: cancelMutation.mutateAsync,
    unpost: unpostMutation.mutateAsync,
    remove: removeMutation.mutateAsync,
  }
}
