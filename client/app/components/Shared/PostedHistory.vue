<template>
  <div class="space-y-3 pb-4">
    <div class="flex flex-wrap items-end gap-3">
      <UIInput
        v-model="searchInput"
        sr-only
        label="Search"
        container-class="w-64"
        placeholder="Search doc#, ref#, description..."
        class="bg-white text-xs" />
      <UIDatePicker v-model="from" label="From" />
      <UIDatePicker v-model="to" label="To" />
      <p v-if="summary" class="pb-2 text-xs text-black/50">
        <strong class="font-medium text-black/80">{{ summary.entry_count }}</strong> entries ·
        closing balance
        <strong class="font-medium text-black/80 tabular-nums">
          {{ formatCurrency(summary.last_balance) }}
        </strong>
      </p>
    </div>

    <div class="rounded-lg border border-black/10 bg-white overflow-hidden">
      <table class="w-full text-xs">
        <thead class="bg-zinc-50">
          <tr>
            <th class="th-sm text-left">Date</th>
            <th class="th-sm text-left">Type</th>
            <th class="th-sm text-left">Doc No.</th>
            <th class="th-sm text-left">Ref No.</th>
            <th class="th-sm text-left">Description</th>
            <th class="th-sm text-right">Amount</th>
            <th class="th-sm text-right">Balance</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="7" class="px-3 py-6 text-center text-black/40">Loading...</td>
          </tr>
          <tr v-for="row in rows" v-else :key="row.id" class="border-t border-black/5">
            <td class="px-3 py-2">{{ formatDate(row.transaction_date) }}</td>
            <td class="px-3 py-2">{{ row.type || row.action || "—" }}</td>
            <td class="px-3 py-2 font-mono">{{ row.doc_no ?? "—" }}</td>
            <td class="px-3 py-2 font-mono">{{ row.ref_no || "—" }}</td>
            <td class="px-3 py-2">{{ row.description || "—" }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.balance) }}</td>
          </tr>
          <tr v-if="!isLoading && rows.length === 0">
            <td colspan="7" class="px-3 py-6 text-center text-black/40">
              No migrated history for this account.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <UIPagination
      v-if="pagination"
      :current-page="pagination.currentPage"
      :last-page="pagination.lastPage"
      :total="pagination.total"
      :from="pagination.from"
      :to="pagination.to"
      @update:current-page="(p: number) => (page = p)" />

    <p class="text-xs text-black/40">
      Pre-cutover activity migrated from the legacy account history. The Ledger tab shows what this
      system has posted since; the two do not overlap.
    </p>
  </div>
</template>

<script setup lang="ts">
/**
 * Legacy GetCustomerHistory / GetSupplierHistory — the posted account history
 * loaded by ETL and, until now, never served. One component for both because
 * the two tables are the same shape; only the endpoint differs.
 */
const props = defineProps<{ endpoint: "customers" | "suppliers"; recordId: string | number }>();

const { $api } = useNuxtApp();
const { formatCurrency, formatDate } = useFormatters();

const searchInput = ref("");
const search = refDebounced(searchInput, 300);
const from = ref<string | null>(null);
const to = ref<string | null>(null);
const page = ref(1);

// Any change to the filters invalidates the page the user is on.
watch([search, from, to], () => {
  page.value = 1;
});

const { data, isLoading } = useQuery<Record<string, any>>({
  queryKey: computed(() => [
    props.endpoint,
    String(props.recordId),
    "history",
    { search: search.value, from: from.value, to: to.value, page: page.value },
  ]),
  queryFn: () =>
    $api(`/${props.endpoint}/${props.recordId}/history`, {
      params: {
        search: search.value || undefined,
        from: from.value || undefined,
        to: to.value || undefined,
        page: page.value,
        per_page: 50,
      },
    }),
  enabled: computed(() => !!props.recordId),
});

const rows = computed(() => data.value?.data ?? []);
const summary = computed(() => data.value?.summary);
const pagination = computed(() =>
  data.value
    ? {
        currentPage: data.value.current_page,
        lastPage: data.value.last_page,
        total: data.value.total,
        from: data.value.from ?? 0,
        to: data.value.to ?? 0,
      }
    : null,
);
</script>
