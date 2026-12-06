import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { PayStatus, PayStatusName } from '../types/common'

/**
 * Fetch the pay_statuses lookup table once and cache forever — the table
 * is read-only and 4 rows. All filter components and badge displays
 * derive their state from this query.
 *
 * Returns helpers to translate between status names and IDs:
 *
 *   const { statuses, idFor, nameFor, namesAsOptions } = usePayStatuses()
 *
 *   idFor('UNPAID')        // => 1
 *   nameFor(3)             // => 'PAID'
 *   namesAsOptions.value   // => [{ value: 1, label: 'UNPAID' }, ...] in workflow order
 */
export function usePayStatuses() {
  const { $api } = useNuxtApp()

  const query = useQuery<PayStatus[]>({
    queryKey: ['pay-statuses'],
    queryFn: () => $api<PayStatus[]>('/pay-statuses'),
    staleTime: Infinity,
    gcTime: Infinity,
  })

  const statuses = computed<PayStatus[]>(() => query.data.value ?? [])

  const nameToId = computed(() => {
    const map: Record<string, number> = {}
    for (const s of statuses.value) map[s.name] = s.id
    return map
  })

  const idToName = computed(() => {
    const map: Record<number, PayStatusName> = {}
    for (const s of statuses.value) map[s.id] = s.name
    return map
  })

  function idFor(name: PayStatusName | string | null | undefined): number | null {
    if (name == null) return null
    return nameToId.value[name as string] ?? null
  }

  function nameFor(id: number | null | undefined): PayStatusName | null {
    if (id == null) return null
    return idToName.value[id] ?? null
  }

  /**
   * Convert a list of status names to their IDs, dropping unknowns.
   * Useful when bridging legacy code that still holds status name strings.
   */
  function idsFor(names: (PayStatusName | string | null | undefined)[]): number[] {
    return names
      .map((n) => idFor(n))
      .filter((id): id is number => id !== null)
  }

  /**
   * The full status list as { value: id, label: name } options for
   * UIMultiSelect / select components. Already in workflow order.
   */
  const namesAsOptions = computed(() =>
    statuses.value.map((s) => ({ value: s.id, label: s.name })),
  )

  return {
    query,
    statuses,
    idFor,
    nameFor,
    idsFor,
    namesAsOptions,
  }
}
