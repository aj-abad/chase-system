/** Explicit selection for document lists that do not use ServerDataTable. */
export function useDocumentSelection(rows: Ref<{ id: string | number }[]>) {
  const selectedIds = ref<string[]>([]);
  const pageIds = computed(() => rows.value.map((row) => String(row.id)));
  const allSelected = computed(() => pageIds.value.length > 0 && pageIds.value.every((id) => selectedIds.value.includes(id)));
  const someSelected = computed(() => selectedIds.value.length > 0 && !allSelected.value);

  function toggle(id: string | number, checked: boolean) {
    const key = String(id);
    selectedIds.value = checked ? [...new Set([...selectedIds.value, key])] : selectedIds.value.filter((value) => value !== key);
  }

  function togglePage(checked: boolean) {
    selectedIds.value = checked ? [...pageIds.value] : [];
  }

  watch(pageIds, (ids) => {
    selectedIds.value = selectedIds.value.filter((id) => ids.includes(id));
  });

  return { selectedIds, allSelected, someSelected, toggle, togglePage };
}
