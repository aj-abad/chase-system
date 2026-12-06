import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { toast } from 'vue-sonner'

export interface User {
  id: number
  name: string
  email: string | null
  level: string | null
  /** Legacy permissions bitmap — superseded by `abilities`. Ignore for RBAC. */
  permissions: Record<string, string> | null
  rate: string | null
  created_at: string
  updated_at: string
  session_lifetime_ms?: number
  /** Assigned RBAC role, or null when the user has none. */
  role: { id: number; code: string; name: string } | null
  /** Flat list of effective permission keys (`{resource}.{action}`). */
  abilities: string[] | null
  /** When true, the user implicitly has every ability. */
  is_superadmin: boolean
  /** When true, the user must change their password before using the app. */
  must_change_password: boolean
}

export interface LoginCredentials {
  code: string
  password: string
}

export function useAuth() {
  const { $api } = useNuxtApp()
  const config = useRuntimeConfig()
  const queryClient = useQueryClient()
  const { stampLogin, clearSession, isExpired, setSessionDuration } = useSessionTimer()

  const {
    data: user,
    isLoading,
    suspense: userSuspense,
  } = useQuery<User | null>({
    queryKey: ['auth', 'user'],
    queryFn: () => $api<User>('/user'),
    retry: false,
    staleTime: 5 * 60 * 1000,
  })

  watch(
    user,
    (u) => {
      if (u?.session_lifetime_ms) setSessionDuration(u.session_lifetime_ms)
    },
    { immediate: true },
  )

  const isAuthenticated = computed(() => !!user.value)

  const loginMutation = useMutation({
    mutationFn: async (credentials: LoginCredentials) => {
      await $fetch(config.public.backendUrl + '/sanctum/csrf-cookie', {
        credentials: 'include',
      })
      return $api<User>('/login', {
        method: 'POST',
        body: credentials,
      })
    },
    onSuccess: () => {
      stampLogin()
      queryClient.invalidateQueries({ queryKey: ['auth', 'user'] })
    },
  })

  const logoutMutation = useMutation({
    mutationFn: () => $api('/logout', { method: 'POST' }),
    onSuccess: () => {
      clearSession()
      queryClient.setQueryData(['auth', 'user'], null)
      queryClient.clear()
      navigateTo('/login')
    },
  })

  // Used by the auth middleware and the periodic session-timer plugin when the
  // 120-minute window elapses. Does client-side cleanup + best-effort backend
  // logout, but leaves navigation to the caller so it can `return navigateTo(...)`
  // from middleware correctly.
  async function forceLogout(reason = 'Your session has expired. Please sign in again.') {
    clearSession()
    queryClient.setQueryData(['auth', 'user'], null)
    queryClient.clear()
    const xsrfToken = useCookie('XSRF-TOKEN').value
    // Raw $fetch (not $api / vue-query mutation) so MutationCache.onError doesn't
    // fire a misleading toast if the backend session is already gone.
    await $fetch(config.public.backendUrl + '/api/logout', {
      method: 'POST',
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
      },
    }).catch(() => {})
    toast.info(reason)
  }

  return {
    user,
    isAuthenticated,
    isLoading,
    userSuspense,
    login: loginMutation.mutateAsync,
    loginError: loginMutation.error,
    isLoggingIn: loginMutation.isPending,
    logout: logoutMutation.mutateAsync,
    isLoggingOut: logoutMutation.isPending,
    forceLogout,
    isSessionExpired: isExpired,
  }
}
