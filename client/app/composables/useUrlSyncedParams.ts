/**
 * A params ref that syncs bidirectionally with the URL query string.
 *
 * - On mount, hydrates from `route.query` (coercing based on the default's type).
 * - On change, writes non-default, non-empty values back to the URL via `router.replace`
 *   (no new history entry, so the back button still works sensibly).
 *
 * Usage:
 *
 *   const params = useUrlSyncedParams({
 *     page: 1,
 *     per_page: 100,
 *     search: '',
 *     sort_by: 'id',
 *     sort_direction: 'desc',
 *   })
 *   const { records, pagination, isLoading } = useCrud('order-slips', params)
 */
export function useUrlSyncedParams<T extends Record<string, any>>(defaults: T): Ref<T> {
  const route = useRoute()
  const router = useRouter()

  // Hydrate initial value from query, respecting the type of each default.
  const initial = { ...defaults } as T
  for (const key of Object.keys(defaults)) {
    const raw = route.query[key]
    if (raw == null) continue
    const v = Array.isArray(raw) ? raw[0] : raw
    if (v == null || v === '') continue
    const defVal = (defaults as any)[key]
    if (typeof defVal === 'number') {
      const n = Number(v)
      if (!Number.isNaN(n)) (initial as any)[key] = n
    } else if (typeof defVal === 'boolean') {
      ;(initial as any)[key] = v === 'true' || v === '1'
    } else {
      ;(initial as any)[key] = String(v)
    }
  }

  const params = ref<T>(initial) as Ref<T>

  // Write back to URL. Strip empty and default values to keep URLs readable.
  watch(
    params,
    (val) => {
      const query: Record<string, string> = {}
      for (const [k, v] of Object.entries(val)) {
        if (v === '' || v == null) continue
        if (v === (defaults as any)[k]) continue
        query[k] = String(v)
      }
      // Avoid a history entry for every keystroke / filter tick.
      router.replace({ query })
    },
    { deep: true },
  )

  return params
}
