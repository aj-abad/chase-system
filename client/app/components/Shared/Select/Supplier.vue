<template>
  <UISearchableSelect
    label="Supplier"
    v-model="model"
    :options="options"
    placeholder="Select supplier..."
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
const { options, isSearching, selectedLabel, onSelect } = useServerSearch("suppliers", searchTerm, {
  labelFn: (s: any) => `${s.code} — ${s.name}`,
  valueFn: (s: any) => s.id,
  initialValue: model,
  readonly: computed(() => props.readonly ?? false),
});
</script>
