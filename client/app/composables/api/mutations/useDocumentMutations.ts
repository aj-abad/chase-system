import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { CreateResponse, PostResponse } from '~/composables/api/types/common'

interface UseDocumentMutationsOptions {
  endpoint: string
}

export function useDocumentMutations<TPayload = Record<string, any>>(
  options: UseDocumentMutationsOptions,
) {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()
  // One submission identity per form, including retries after a lost response.
  const requestKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('')
  let pendingCreate: Promise<CreateResponse> | null = null

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', options.endpoint] })
    if (id) queryClient.invalidateQueries({ queryKey: [options.endpoint, String(id)] })
  }

  const createMutation = useMutation({
    mutationFn: (payload: TPayload) =>
      $api<CreateResponse>(`/${options.endpoint}`, { method: 'POST', body: payload as Record<string, any>, headers: { 'Idempotency-Key': requestKey } }),
    onSuccess: () => invalidate(),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: Partial<TPayload> }) =>
      $api(`/${options.endpoint}/${id}`, { method: 'PUT', body: payload as Record<string, any> }),
    onSuccess: (_, vars) => invalidate(vars.id),
    // 409 = optimistic-concurrency conflict. Refetch so the user sees the other
    // writer's changes; the server's conflict message is surfaced by the global
    // MutationCache.onError toast. The page keeps the form dirty (its edits are
    // preserved) so the user can reapply over the refreshed baseline.
    onError: (error: any, vars) => {
      if (error?.response?.status === 409 || error?.statusCode === 409) {
        queryClient.invalidateQueries({ queryKey: [options.endpoint, String(vars.id)] })
      }
    },
  })

  const postMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api<PostResponse>(`/${options.endpoint}/${id}/post`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  const cancelMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/${options.endpoint}/${id}/cancel`, {
        method: 'POST',
        body: { cancelled_reason: reason },
      }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const unpostMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/${options.endpoint}/${id}/unpost`, {
        method: 'POST',
        body: { unposted_reason: reason },
      }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const removeMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/${options.endpoint}/${id}`, { method: 'DELETE' }),
    onSuccess: (_, id) => invalidate(id),
  })

  return {
    create: (payload: TPayload) => {
      if (!pendingCreate) {
        pendingCreate = createMutation.mutateAsync(payload).catch((error) => {
          pendingCreate = null
          throw error
        })
      }
      return pendingCreate
    },
    isCreating: createMutation.isPending,
    createError: createMutation.error,
    update: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,
    updateError: updateMutation.error,
    post: postMutation.mutateAsync,
    isPosting: postMutation.isPending,
    postError: postMutation.error,
    cancel: cancelMutation.mutateAsync,
    isCancelling: cancelMutation.isPending,
    cancelError: cancelMutation.error,
    unpost: unpostMutation.mutateAsync,
    isUnposting: unpostMutation.isPending,
    unpostError: unpostMutation.error,
    remove: removeMutation.mutateAsync,
    isRemoving: removeMutation.isPending,
    removeError: removeMutation.error,
  }
}
