import type { User } from '~/composables/useAuth'

export default defineNuxtRouteMiddleware(async (to) => {
  if (to.path === '/login') return
  if (to.meta.auth === false) return

  const { isExpired, stampLogin } = useSessionTimer()

  // 120 min idle — kick back to /login without calling the backend.
  if (isExpired()) {
    const { forceLogout } = useAuth()
    await forceLogout()
    return navigateTo('/login')
  }

  const config = useRuntimeConfig()
  const queryClient = useQueryClient()

  let user: User
  try {
    user = await $fetch<User>('/api/user', {
      baseURL: config.public.backendUrl,
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    // Heartbeat: navigation resets the idle timer. Also backfills a stamp for
    // users with a valid backend session but no client stamp yet.
    stampLogin()
    // Keep the vue-query cache in sync so usePermissions()/Account reflect the
    // freshest user (role + abilities) without a second request.
    queryClient.setQueryData(['auth', 'user'], user)
  } catch {
    return navigateTo('/login')
  }

  // Forced password reset takes precedence over everything except /login.
  if (user.must_change_password && to.path !== '/change-password') {
    return navigateTo('/change-password')
  }

  // Per-route permission gate. Superadmins bypass. Skipped while a password
  // reset is pending (the redirect above already owns navigation).
  const required = to.meta.permission as string | string[] | undefined
  if (required && !user.must_change_password) {
    const keys = Array.isArray(required) ? required : [required]
    const allowed = user.is_superadmin || keys.some((k) => (user.abilities ?? []).includes(k))
    if (!allowed) return navigateTo('/')
  }
})
