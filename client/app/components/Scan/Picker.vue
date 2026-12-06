<template>
  <UISearchableSelect
    ref="selectRef"
    sr-only
    :label="`${module.label} ID`"
    :model-value="null"
    @update:model-value="onPick($event || null)"
    v-model:search-term="search"
    :options="options"
    :is-searching="isSearching"
    async
    :placeholder="`Search ${module.label} by # or name...`" />
</template>

<script setup lang="ts">
import { useQuery } from "@tanstack/vue-query";
import type { ScanModule } from "./types";

interface Props {
  module: ScanModule;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  select: [record: Record<string, any>];
}>();

const { $api } = useNuxtApp();

const search = ref("");
const debouncedSearch = refDebounced(search, 300);

interface Paginated<T> {
  data: T[];
}

const { data: results, isFetching: isSearching } = useQuery<Record<string, any>[]>({
  queryKey: computed(() => ["scan-picker", props.module.endpoint, debouncedSearch.value]),
  queryFn: async () => {
    // scannable=1 narrows to documents the scan endpoint will accept (e.g.
    // OPEN picklists). Endpoints without scan support ignore the param.
    const res = await $api<Paginated<Record<string, any>>>(
      `/${props.module.endpoint}?search=${encodeURIComponent(debouncedSearch.value)}&per_page=20&scannable=1`,
    );
    return res.data ?? [];
  },
  placeholderData: (prev) => prev,
});

const options = computed(() =>
  (results.value ?? []).map((r) => ({
    value: r.id as number,
    label: props.module.labelFor(r),
  })),
);

const selectRef = ref<{ focus: () => void } | null>(null);

onMounted(() => {
  nextTick(() => selectRef.value?.focus());
});

function onPick(id: string | number | null) {
  if (id == null) return;
  const record = (results.value ?? []).find((r) => r.id === id);
  if (!record) return;
  emit("select", record);
  search.value = "";
}
</script>
