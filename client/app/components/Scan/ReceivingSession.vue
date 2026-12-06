<template>
  <div class="mb-4 space-y-3">
    <UISearchableSelect
      v-model="poId"
      v-model:search-term="search"
      label="Purchase order"
      :options="options"
      :is-searching="isSearching"
      async
      placeholder="Search posted P.O. by number or supplier..." />
    <UIInput v-model="invoice" label="Supplier invoice no." maxlength="20" />
    <UIButton :disabled="!poId || !invoice.trim() || opening" @click="start">
      {{ opening ? "Opening receiving..." : "Receive this invoice" }}
    </UIButton>
    <p v-if="error" role="alert" class="text-sm text-red-800">{{ error }}</p>
    <p class="text-xs text-black/60">Create one receiving per supplier invoice. Scan only the goods delivered for this invoice.</p>
  </div>
</template>

<script setup lang="ts">
import { useQuery } from "@tanstack/vue-query";

const emit = defineEmits<{ created: [record: { id: number }] }>();
const { $api } = useNuxtApp();
const poId = ref<number | string | null>(null);
const invoice = ref("");
const search = ref("");
const term = refDebounced(search, 300);
const opening = ref(false);
const error = ref("");
const { data, isFetching } = useQuery({
  queryKey: computed(() => ["receiving-po", term.value]),
  queryFn: ({ signal }) => $api<any>("/purchase-orders", { signal, query: { search: term.value, for_receiving: 1, per_page: 20 } }),
});
const isSearching = computed(() => isFetching.value || search.value !== term.value);
const options = computed(() => (isSearching.value ? [] : data.value?.data ?? []).map((po: any) => ({
  value: po.id,
  label: `PO #${po.id} — ${po.supplier?.name ?? "—"}`,
})));

async function start() {
  if (opening.value || !poId.value || !invoice.value.trim()) return;
  opening.value = true;
  error.value = "";
  try {
    const record = await $api<{ id: number }>(`/stock-receivings/from-po/${poId.value}`, {
      method: "POST", body: { ref_no: invoice.value.trim(), for_scanning: true },
    });
    emit("created", record);
  } catch (err: any) {
    error.value = err?.data?.message ?? "Could not open receiving. Check the purchase order and try again.";
  } finally {
    opening.value = false;
  }
}
</script>
