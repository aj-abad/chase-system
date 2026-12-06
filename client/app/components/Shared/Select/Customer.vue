<template>
  <UISearchableSelect
    label="Customer"
    v-model="model"
    :options="options"
    placeholder="Select customer..."
    :readonly="readonly"
    async
    v-model:search-term="searchTerm"
    :is-searching="isSearching"
    :selected-label="selectedLabel"
    @select="onSelect" />
</template>

<script setup lang="ts">
const props = defineProps<{
  readonly?: boolean;
}>();

const model = defineModel<string | number | null>();

const searchTerm = ref("");
const { options, isSearching, selectedLabel, onSelect } = useServerSearch("customers", searchTerm, {
  labelFn: (c: any) => `${c.code} — ${c.name}`,
  valueFn: (c: any) => c.id,
  initialValue: model,
  readonly: computed(() => props.readonly ?? false),
});
</script>
