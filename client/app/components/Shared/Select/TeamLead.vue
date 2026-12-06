<template>
  <UISearchableSelect
    label="Team Lead"
    v-model="model"
    :options="options"
    placeholder="Select team lead..."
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

const model = defineModel<number | null>();

const searchTerm = ref("");
const { options, isSearching, selectedLabel, onSelect } = useServerSearch("team-leaders", searchTerm, {
  labelFn: (t: any) => t.name,
  valueFn: (t: any) => t.id,
  initialValue: model,
  readonly: computed(() => props.readonly ?? false),
});
</script>
