import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'

export function useLookup(
  endpoint: string,
  filters?: Ref<Record<string, (string | number)[]>>,
  options?: { perPage?: number; showAll?: boolean },
) {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const queryKey = computed(() =>
    filters ? ['lookup', endpoint, JSON.stringify(filters.value)] : ['lookup', endpoint],
  )

  const { data, isLoading, error } = useQuery<Record<string, any>[]>({
    queryKey,
    queryFn: async () => {
      let url = `/${endpoint}`
      const query = new URLSearchParams()
      if (options?.perPage) {
        query.set('per_page', String(options.perPage))
      }
      if (options?.showAll) {
        query.set('show_all', '1')
      }
      if (filters?.value) {
        for (const [column, values] of Object.entries(filters.value)) {
          if (values.length > 0) {
            query.set(`filter[${column}]`, values.join(','))
          }
        }
      }
      const qs = query.toString()
      if (qs) url += `?${qs}`
      const response = await $api(url)
      // Handle both flat arrays and paginated responses (e.g. { data: [...] })
      if (Array.isArray(response)) return response
      if (response && typeof response === 'object' && Array.isArray((response as any).data)) {
        return (response as any).data
      }
      return response
    },
  })

  const createMutation = useMutation({
    mutationFn: (body: Record<string, any>) =>
      $api(`/${endpoint}`, { method: 'POST', body }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['lookup', endpoint] }),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, ...body }: Record<string, any>) =>
      $api(`/${endpoint}/${id}`, { method: 'PUT', body }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['lookup', endpoint] }),
  })

  const deleteMutation = useMutation({
    mutationFn: (id: number) =>
      $api(`/${endpoint}/${id}`, { method: 'DELETE' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['lookup', endpoint] }),
  })

  return {
    records: computed(() => data.value ?? []),
    isLoading,
    error,
    create: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    createError: createMutation.error,
    update: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,
    updateError: updateMutation.error,
    remove: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,
  }
}
