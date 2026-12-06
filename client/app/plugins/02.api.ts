export default defineNuxtPlugin(() => {
  const config = useRuntimeConfig()

  const api = $fetch.create({
    baseURL: config.public.backendUrl + '/api',
    credentials: 'include',
    onRequest({ options }) {
      const token = useCookie('XSRF-TOKEN').value
      if (token) {
        options.headers.set('X-XSRF-TOKEN', token)
      }
      options.headers.set('Accept', 'application/json')
    },
    onResponse({ request, response }) {
      // Idle-timeout heartbeat: any successful authed request extends the window.
      if (!response.ok) return
      const url = typeof request === 'string' ? request : request.url
      // Don't extend on logout — the mutation clears the stamp right after,
      // and we want /logout to terminate (not renew) the session.
      if (url.includes('/logout')) return
      const { stampLogin, loginAt } = useSessionTimer()
      // Only extend established sessions; don't bootstrap one from an unexpected
      // 2xx on an unauthenticated endpoint.
      if (loginAt.value > 0) stampLogin()
    },
  })

  return {
    provide: { api },
  }
})
