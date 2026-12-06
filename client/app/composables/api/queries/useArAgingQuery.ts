import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'

export interface ArAgingFilters {
  as_of_date?: string
  customer_code?: string
  salesman_id?: string
}

export interface ArAgingRow {
  customer_code: string
  company: string
  current: number
  days_30: number
  days_60: number
  days_90: number
  over_90: number
  total: number
}

export function useArAgingQuery(filters: MaybeRef<ArAgingFilters>, enabled: MaybeRef<boolean> = true) {
  const { $api } = useNuxtApp()
  const resolvedFilters = toRef(filters)
  const resolvedEnabled = toRef(enabled)
  return useQuery<ArAgingRow[]>({
    queryKey: ['ar-ledgers', 'aging', resolvedFilters],
    queryFn: () => {
      const params: Record<string, string> = {}
      const f = toValue(resolvedFilters)
      if (f.as_of_date) params.as_of_date = f.as_of_date
      if (f.customer_code) params.customer_code = f.customer_code
      if (f.salesman_id) params.salesman_id = f.salesman_id
      const qs = new URLSearchParams(params).toString()
      return $api<{ data: ArAgingRow[] }>(`/ar-ledgers/aging${qs ? '?' + qs : ''}`).then(r => r.data)
    },
    enabled: computed(() => toValue(resolvedEnabled)),
  })
}
