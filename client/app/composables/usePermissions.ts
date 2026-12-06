/**
 * RBAC permission helpers backed by the current user's `abilities`.
 *
 * A permission KEY is `"{resource}.{action}"` (e.g. `sales-invoices.post`).
 * Superadmins implicitly hold every ability. All helpers read the reactive
 * `useAuth().user` ref, so `can`/`canAny` re-evaluate when the user loads or
 * their abilities change.
 */
export function usePermissions() {
  const { user } = useAuth()

  const isSuperadmin = computed(() => user.value?.is_superadmin === true)

  function can(key: string): boolean {
    const u = user.value
    if (!u) return false
    if (u.is_superadmin) return true
    return (u.abilities ?? []).includes(key)
  }

  function canAny(keys: string[]): boolean {
    if (keys.length === 0) return true
    const u = user.value
    if (!u) return false
    if (u.is_superadmin) return true
    const abilities = u.abilities ?? []
    return keys.some((k) => abilities.includes(k))
  }

  return { can, canAny, isSuperadmin }
}
