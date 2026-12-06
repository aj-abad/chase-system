import type { Ref } from 'vue'

// Fallback used only before the first /user response seeds the real value from
// the backend's SESSION_LIFETIME. Once seeded, the value is cached in
// localStorage so reloads don't regress to the fallback.
const DEFAULT_DURATION_MS = 15 * 60 * 1000
const LOGIN_AT_KEY = 'chase-rms:login-at'
const DURATION_KEY = 'chase-rms:session-duration-ms'

// Module-level singletons: `useLocalStorage` attaches a window `storage` event
// listener that only auto-cleans up inside a Vue effect scope. Creating one
// ref per call (i.e. per $api response) would leak listeners.
let _loginAt: Ref<number> | null = null
let _durationMs: Ref<number> | null = null

export function useSessionTimer() {
  _loginAt ??= useLocalStorage<number>(LOGIN_AT_KEY, 0)
  _durationMs ??= useLocalStorage<number>(DURATION_KEY, DEFAULT_DURATION_MS)
  const loginAt = _loginAt
  const durationMs = _durationMs

  function stampLogin() {
    loginAt.value = Date.now()
  }

  function clearSession() {
    loginAt.value = 0
  }

  function setSessionDuration(ms: number) {
    if (ms > 0) durationMs.value = ms
  }

  function isExpired(): boolean {
    const t = loginAt.value
    return t > 0 && Date.now() - t >= durationMs.value
  }

  function msRemaining(): number {
    const t = loginAt.value
    if (!t) return durationMs.value
    return Math.max(0, durationMs.value + t - Date.now())
  }

  return {
    loginAt,
    durationMs,
    stampLogin,
    clearSession,
    setSessionDuration,
    isExpired,
    msRemaining,
  }
}
