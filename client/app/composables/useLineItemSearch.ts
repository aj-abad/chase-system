import { useQuery } from '@tanstack/vue-query'

export function useLineItemSearch(opts?: {
  readonly?: Ref<boolean>
  /** When set, restrict the item search to this supplier (procurement docs). */
  supplierId?: Ref<number | string | null | undefined>
  supplierCode?: Ref<string | null | undefined>
  /** Dim options with no sellable on-hand. Sales docs only (advisory). */
  dimNoStock?: boolean
}) {
  const { $api } = useNuxtApp()
  const isReadonly = opts?.readonly ?? ref(false)
  const supplierId = opts?.supplierId ?? ref(undefined)
  const supplierCode = opts?.supplierCode ?? ref(undefined)
  const dimNoStock = opts?.dimNoStock ?? false

  const itemSearch = ref('')
  const debouncedItemSearch = refDebounced(itemSearch, 300)

  const { data: itemSearchResults, isFetching, isPlaceholderData } = useQuery<any[]>({
    queryKey: computed(() => ['line-item-search', debouncedItemSearch.value, supplierId.value ?? null, supplierCode.value ?? null]),
    queryFn: async ({ signal }) => {
      const params = new URLSearchParams({ search: debouncedItemSearch.value.trim(), per_page: '20', lookup: '1' })
      if (supplierId.value != null && supplierId.value !== '') {
        params.set('supplier_id', String(supplierId.value))
      }
      if (supplierCode.value) params.set('supplier_code', supplierCode.value)
      const res = await $api<any>(`/items?${params.toString()}`, { signal })
      return Array.isArray(res) ? res : res.data ?? []
    },
    enabled: computed(() => !isReadonly.value),
    placeholderData: (prev: any) => prev,
  })

  const isSearchingItems = computed(() => isFetching.value || itemSearch.value !== debouncedItemSearch.value)
  const currentResults = computed(() =>
    isSearchingItems.value || isPlaceholderData.value ? [] : (itemSearchResults.value ?? []),
  )

  const itemOptions = computed(() =>
    currentResults.value.map((item: any) => ({
      value: item.id,
      label: `${item.code} — ${item.description}`,
      muted: dimNoStock ? itemOnHand(item) <= 0 : false,
    }))
  )

  function itemLabel(line: Record<string, any>): string {
    if (!line.item_id) return ''
    return [line.item_code, line.item_description].filter(Boolean).join(' — ')
  }

  function resolveItem(itemId: string | number): Record<string, any> | undefined {
    return currentResults.value.find((i: any) => String(i.id) === String(itemId))
  }

  // On-hand across the two live sellable buckets. The /items search already
  // returns full item rows, so no extra request is needed to dim zero-stock options.
  function itemOnHand(item: any): number {
    return (Number(item.stock_stockroom) || 0) + (Number(item.stock_selling_area) || 0)
  }

  return {
    itemSearch,
    itemOptions,
    isSearchingItems,
    itemLabel,
    resolveItem,
  }
}
