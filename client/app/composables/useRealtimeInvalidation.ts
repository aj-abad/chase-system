import type { MaybeRefOrGetter } from 'vue'

interface UseRealtimeInvalidationOptions {
  endpoint: string
  id?: MaybeRefOrGetter<number | string | undefined>
}

export function useRealtimeInvalidation(options: UseRealtimeInvalidationOptions) {
  const { $echo } = useNuxtApp()
  const queryClient = useQueryClient()

  const channelName = `entity.${options.endpoint}`

  const channel = $echo.private(channelName)

  channel.listen('.entity.changed', (event: { endpoint: string; id: number | string; action: string }) => {
    const watchedId = toValue(options.id)

    // Always invalidate the list query so index pages stay fresh
    queryClient.invalidateQueries({ queryKey: ['crud', options.endpoint] })

    // Invalidate the specific record if no ID filter or if ID matches
    if (!watchedId || String(event.id) === String(watchedId)) {
      queryClient.invalidateQueries({ queryKey: [options.endpoint, String(event.id)] })
    }
  })

  onScopeDispose(() => {
    $echo.leave(channelName)
  })
}
