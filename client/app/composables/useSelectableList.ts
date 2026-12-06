import type { Ref, ComputedRef } from 'vue'

export function useSelectableList<T extends { id: number }>(
  items: Ref<T[] | undefined> | ComputedRef<T[]>,
) {
  const cache = new Map<number, T>()
  const selectedIds = ref<number[]>([])

  const selectedItems = computed(() =>
    selectedIds.value.map(id => cache.get(id)).filter(Boolean) as T[],
  )

  const selectedCount = computed(() => selectedIds.value.length)

  /** Items from current results + pinned selected items not in current results. */
  const displayItems = computed(() => {
    const current = items.value ?? []
    const currentIds = new Set(current.map(item => item.id))
    const pinned = selectedItems.value.filter(item => !currentIds.has(item.id))
    return [...pinned, ...current]
  })

  const allSelected = computed(() => {
    const list = items.value ?? []
    return list.length > 0 && list.every(item => selectedIds.value.includes(item.id))
  })

  function findItem(id: number): T | undefined {
    return (items.value ?? []).find(item => item.id === id)
  }

  function toggle(id: number) {
    const idx = selectedIds.value.indexOf(id)
    if (idx >= 0) {
      selectedIds.value.splice(idx, 1)
      cache.delete(id)
    } else {
      const item = findItem(id)
      if (item) {
        cache.set(id, item)
        selectedIds.value.push(id)
      }
    }
  }

  function toggleAll(select: boolean) {
    if (select) {
      for (const item of items.value ?? []) {
        if (!selectedIds.value.includes(item.id)) {
          cache.set(item.id, item)
          selectedIds.value.push(item.id)
        }
      }
    } else {
      for (const id of [...selectedIds.value]) {
        cache.delete(id)
      }
      selectedIds.value = []
    }
  }

  function isSelected(id: number): boolean {
    return selectedIds.value.includes(id)
  }

  return {
    selectedIds,
    selectedItems,
    selectedCount,
    displayItems,
    allSelected,
    toggle,
    toggleAll,
    isSelected,
  }
}
