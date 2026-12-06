import { toRef, toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import type { SalesInvoice } from '../types/sales-invoice'

export function useSalesInvoiceQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = toRef(id)
  return useQuery<SalesInvoice>({
    queryKey: ['sales-invoices', resolvedId],
    queryFn: () => $api<SalesInvoice>(`/sales-invoices/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
