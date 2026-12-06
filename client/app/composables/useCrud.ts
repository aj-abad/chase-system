import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'

export interface PaginationParams {
  page: number
  per_page: number
  search?: string
  [key: string]: any
}

export function useCrud(endpoint: string, params: Ref<PaginationParams>) {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()
  const queryKey = computed(() => ['crud', endpoint, JSON.stringify(params.value)])

  const { data, isLoading, isFetching, isPlaceholderData, error } = useQuery<PaginatedResponse>({
    queryKey,
    queryFn: () => {
      const query = new URLSearchParams()
      for (const [key, value] of Object.entries(params.value)) {
        if (value !== undefined && value !== null && value !== '') {
          query.set(key, String(value))
        }
      }
      return $api(`/${endpoint}?${query.toString()}`)
    },
    placeholderData: keepPreviousData,
  })

  const createMutation = useMutation({
    mutationFn: (body: Record<string, any>) =>
      $api(`/${endpoint}`, { method: 'POST', body }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['crud', endpoint] }),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, ...body }: Record<string, any>) =>
      $api(`/${endpoint}/${id}`, { method: 'PUT', body }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['crud', endpoint] }),
  })

  const deleteMutation = useMutation({
    mutationFn: (id: number) =>
      $api(`/${endpoint}/${id}`, { method: 'DELETE' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['crud', endpoint] }),
  })

  const fetchOne = (id: number) => {
    return useQuery<Record<string, any>>({
      queryKey: ['crud', endpoint, id],
      queryFn: () => $api(`/${endpoint}/${id}`),
    })
  }

  return {
    records: computed(() => data.value?.data ?? []),
    pagination: computed(() => data.value ? {
      currentPage: data.value.current_page,
      lastPage: data.value.last_page,
      perPage: data.value.per_page,
      total: data.value.total,
      from: data.value.from,
      to: data.value.to,
    } : null),
    isLoading,
    isFetching,
    isPlaceholderData,
    error,
    create: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    createError: createMutation.error,
    update: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,
    updateError: updateMutation.error,
    remove: deleteMutation.mutateAsync,
    isDeleting: deleteMutation.isPending,
    fetchOne,
  }
}
