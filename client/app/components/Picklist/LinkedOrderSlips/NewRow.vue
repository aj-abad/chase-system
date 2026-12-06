<template>
  <tr class="border-t border-black/5">
    <td class="px-3 py-2" colspan="6">
      <UISearchableSelect
        ref="selectRef"
        sr-only
        label="Order Slip"
        :model-value="null"
        @update:model-value="onSelectOs($event || null)"
        v-model:search-term="osSearch"
        :options="osOptions"
        :is-searching="isSearchingOs"
        async
        placeholder="Search OS by # or customer..." />
    </td>
    <td class="px-3 py-2 text-center">
      <button class="text-black/30 hover:text-red-600 cursor-pointer" @click="emit('cancel')">
        <PhX class="size-3.5" />
      </button>
    </td>
  </tr>
</template>

<script setup lang="ts">
import { PhX } from "@phosphor-icons/vue";
import { useQuery } from "@tanstack/vue-query";

interface Props {
  excludedIds: Set<number>;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  select: [os: Record<string, any>];
  cancel: [];
}>();

const { $api } = useNuxtApp();

const osSearch = ref("");
const debouncedOsSearch = refDebounced(osSearch, 300);

const { data: osSearchResults, isFetching: isSearchingOs } = useQuery<any[]>({
  queryKey: computed(() => ["picklist-eligible-os", debouncedOsSearch.value]),
  queryFn: () =>
    $api<any[]>(
      `/order-slips/picklist-eligible?search=${encodeURIComponent(debouncedOsSearch.value)}`,
    ),
  placeholderData: (prev) => prev,
});

const osOptions = computed(() =>
  (osSearchResults.value ?? [])
    .filter((os: any) => !props.excludedIds.has(os.id))
    .map((os: any) => ({
      value: os.id,
      label: `OS #${os.id} — ${os.customer?.name ?? "—"}`,
    })),
);

const selectRef = ref<{ focus: () => void } | null>(null);

defineExpose({
  focus: () => selectRef.value?.focus(),
});

function onSelectOs(osId: string | number | null) {
  if (!osId) return;
  const os = (osSearchResults.value ?? []).find((o: any) => o.id === osId);
  if (!os) return;
  emit("select", os);
  osSearch.value = "";
}
</script>
