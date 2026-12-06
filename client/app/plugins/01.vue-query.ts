import { VueQueryPlugin, QueryClient, MutationCache } from '@tanstack/vue-query'
import { toast } from 'vue-sonner'

export default defineNuxtPlugin((nuxtApp) => {
  const queryClient = new QueryClient({
    mutationCache: new MutationCache({
      onError: (error: any) => {
        const message = error?.data?.message || error?.message || 'An error occurred'
        toast.error(message)
      },
    }),
  })

  nuxtApp.vueApp.use(VueQueryPlugin, { queryClient })
})
