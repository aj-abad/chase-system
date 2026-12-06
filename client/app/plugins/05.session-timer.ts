import { toast } from 'vue-sonner'

const WARN_BEFORE_MS = 5 * 60 * 1000

// Catches users sitting idle on a page past the session window, and warns them
// before it happens. The auth middleware handles the navigation case.
export default defineNuxtPlugin((nuxtApp) => {
  const { isExpired, msRemaining, loginAt } = useSessionTimer()

  // Remember which stamp we've already warned for, so the toast fires at most
  // once per window. Any heartbeat changes `loginAt` and re-arms us.
  let warnedForStamp = 0

  async function checkExpiry() {
    if (isExpired()) {
      warnedForStamp = 0
      await nuxtApp.runWithContext(async () => {
        const { forceLogout } = useAuth()
        await forceLogout()
        await navigateTo('/login')
      })
      return
    }
    const stamp = loginAt.value
    if (!stamp) return
    if (msRemaining() <= WARN_BEFORE_MS && warnedForStamp !== stamp) {
      toast.warning('Your session expires in 5 minutes. Any action will keep you signed in.', {
        duration: 10_000,
      })
      warnedForStamp = stamp
    }
  }

  let intervalId: ReturnType<typeof setInterval> | null = null

  nuxtApp.hook('app:mounted', () => {
    // Run once in case the tab was left open near or past the window.
    void checkExpiry()
    intervalId = setInterval(() => void checkExpiry(), 60_000)
  })

  // HMR cleanup so dev reloads don't stack intervals.
  if (import.meta.hot) {
    import.meta.hot.dispose(() => {
      if (intervalId) clearInterval(intervalId)
    })
  }
})
