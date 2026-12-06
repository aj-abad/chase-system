import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { VanLoadingPayload, VanLoadingReturnPayload } from '../types/van-loading'

/**
 * Van-loading mutations: the canonical create/update/post/unpost/cancel set
 * plus the two van-specific workflow verbs — `release` (load the van, decrement
 * stock) and `recordReturns` (PUT what came back, compute sold).
 */
export function useVanLoadingMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()
  const base = useDocumentMutations<VanLoadingPayload>({ endpoint: 'van-loadings' })

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'van-loadings'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['van-loadings', String(id)] })
  }

  const releaseMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/van-loadings/${id}/release`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  const recordReturnsMutation = useMutation({
    mutationFn: ({ id, returns }: { id: number | string; returns: VanLoadingReturnPayload[] }) =>
      $api(`/van-loadings/${id}/returns`, { method: 'PUT', body: { returns } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  // Supervisor's reset of over-scanned lines on the load check.
  const clearMisscansMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/van-loadings/${id}/clear-misscans`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  return {
    ...base,
    release: releaseMutation.mutateAsync,
    isReleasing: releaseMutation.isPending,
    recordReturns: recordReturnsMutation.mutateAsync,
    isRecordingReturns: recordReturnsMutation.isPending,
    clearMisscans: clearMisscansMutation.mutateAsync,
    isClearingMisscans: clearMisscansMutation.isPending,
  }
}
