import { useQuery } from '@tanstack/vue-query'
import type { SearchableOption } from '~/components/UI/SearchableSelect.vue'

interface ServerSearchOptions {
  labelFn: (record: any) => string
  valueFn: (record: any) => string | number
  initialValue?: Ref<string | number | null | undefined>
  perPage?: number
  debounceMs?: number
  readonly?: Ref<boolean>
}

export function useServerSearch(
  endpoint: string,
  searchTerm: Ref<string>,
  opts: ServerSearchOptions,
) {
  const { $api } = useNuxtApp()
  const perPage = opts.perPage ?? 20
  const debounceMs = opts.debounceMs ?? 300
  const itemLookup = endpoint === 'items' ? '&lookup=1' : ''

  const debouncedTerm = refDebounced(searchTerm, debounceMs)

  const isReadonly = opts.readonly ?? ref(false)

  // Server search query — fires when user types (disabled when readonly)
  const { data: searchResults, isFetching, isPlaceholderData } = useQuery<any[]>({
    queryKey: computed(() => ['server-search', endpoint, debouncedTerm.value, perPage]),
    queryFn: async ({ signal }) => {
      const response = await $api(`/${endpoint}?search=${encodeURIComponent(debouncedTerm.value.trim())}&per_page=${perPage}${itemLookup}`, { signal })
      if (Array.isArray(response)) return response
      if (response && typeof response === 'object' && Array.isArray((response as any).data)) {
        return (response as any).data
      }
      return []
    },
    enabled: computed(() => !isReadonly.value),
    placeholderData: (prev: any) => prev,
  })
  const isSearching = computed(() => isFetching.value || searchTerm.value !== debouncedTerm.value)

  // Initial value resolution — one-time fetch for edit mode
  const selectedLabel = ref('')

  const initialId = opts.initialValue
    ? computed(() => opts.initialValue!.value)
    : ref(null)

  watch(initialId, (id) => {
    const current = (searchResults.value ?? []).find((record: any) => String(opts.valueFn(record)) === String(id))
    selectedLabel.value = current ? opts.labelFn(current) : ''
  }, { flush: 'sync' })

  const { data: initialRecord } = useQuery<any>({
    queryKey: computed(() => ['server-search', endpoint, 'initial', String(initialId.value)]),
    queryFn: async () => {
      const id = initialId.value
      if (!id) return null
      // If value looks like a numeric ID, fetch directly; otherwise search by term
      if (typeof id === 'number' || /^\d+$/.test(String(id))) {
        return await $api(`/${endpoint}/${id}`)
      }
      // Fallback: search for the value (e.g., code)
      const response = await $api<any>(`/${endpoint}?search=${encodeURIComponent(String(id))}&per_page=100${itemLookup}`)
      const items = Array.isArray(response) ? response : response.data
      return items?.find((item: any) => String(opts.valueFn(item)) === String(id)) ?? null
    },
    enabled: computed(() => initialId.value != null && initialId.value !== '' && !selectedLabel.value),
  })

  // Update selectedLabel when initial record loads
  watch(initialRecord, (record) => {
    if (record && !selectedLabel.value) {
      selectedLabel.value = opts.labelFn(record)
    }
  }, { immediate: true })

  // Resolved initial option (for edit mode display)
  const initialOption = computed<SearchableOption | null>(() => {
    if (!initialRecord.value || String(opts.valueFn(initialRecord.value)) !== String(initialId.value)) return null
    return {
      value: opts.valueFn(initialRecord.value),
      label: opts.labelFn(initialRecord.value),
    }
  })

  // Map search results to options, always including the resolved initial option
  const options = computed<SearchableOption[]>(() => {
    if (isSearching.value || isPlaceholderData.value) return []
    const results = (searchResults.value ?? []).map((r: any) => ({
      value: opts.valueFn(r),
      label: opts.labelFn(r),
    }))
    // Merge initial option if it exists and isn't already in results
    if (!searchTerm.value.trim() && initialOption.value && !results.some(o => String(o.value) === String(initialOption.value!.value))) {
      return [initialOption.value, ...results]
    }
    return results
  })

  // Update selectedLabel when user picks an option
  function onSelect(value: string | number | null) {
    if (value == null) {
      selectedLabel.value = ''
      return
    }
    const opt = options.value.find(o => String(o.value) === String(value))
    if (opt) {
      selectedLabel.value = opt.label
    }
  }

  return {
    options,
    isSearching: computed(() => isSearching.value),
    selectedLabel: readonly(selectedLabel),
    onSelect,
  }
}
