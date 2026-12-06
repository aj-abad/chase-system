import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { CreateResponse } from '~/composables/api/types/common'

export function useEntityMutations<TPayload = Record<string, any>>(endpoint: string) {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', endpoint] })
    if (id) queryClient.invalidateQueries({ queryKey: [endpoint, String(id)] })
  }

  const createMutation = useMutation({
    mutationFn: (payload: TPayload) =>
      $api<CreateResponse>(`/${endpoint}`, { method: 'POST', body: payload as Record<string, any> }),
    onSuccess: () => invalidate(),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: TPayload }) =>
      $api(`/${endpoint}/${id}`, { method: 'PUT', body: payload as Record<string, any> }),
    onSuccess: (_, vars) => invalidate(vars.id),
  })

  const removeMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/${endpoint}/${id}`, { method: 'DELETE' }),
    onSuccess: (_, id) => invalidate(id),
  })

  return {
    create: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    createError: createMutation.error,
    update: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,
    updateError: updateMutation.error,
    remove: removeMutation.mutateAsync,
    isRemoving: removeMutation.isPending,
  }
}
