<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div>
        <NuxtLink to="/transactions" class="text-xs text-black/40 hover:text-black/60">Transactions</NuxtLink>
        <h1 class="text-lg font-semibold">Credit Memos</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/credit-memos/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <div class="mb-2 flex flex-wrap items-end gap-3 shrink-0">
      <UIInput
        v-model="searchInput"
        sr-only
        label="Search"
        type="text"
        container-class="w-64"
        placeholder="Search doc#, customer..."
        class="bg-white text-xs placeholder:truncate" />
      <UIMultiSelect v-model="filters.doc_status_id" label="Doc Status" :options="docStatusOptions" />
      <UIMultiSelect v-model="filters.doc_type" label="Type" :options="docTypeOptions" />
      <UIMultiSelect v-model="filters.pay_status_id" label="Pay Status" :options="payStatusOptions" />
    </div>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table class="w-full text-xs transition-opacity duration-150" :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="id" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Doc #</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="cm_date" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Date</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="customer" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Customer</UISortHeader>
            </th>
            <th class="px-4 py-3 text-center font-medium text-black/60">
              <UISortHeader column="doc_type" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Type</UISortHeader>
            </th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader column="cm_amount" align="right" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Amount</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Doc Status</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Pay Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="7" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="cm in records"
            :key="cm.id"
            class="border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            :class="cm.doc_status_name === 'POSTED' ? 'bg-blue-50/50' : cm.doc_status_name === 'CANCELLED' ? 'bg-zinc-50/50 opacity-60' : 'bg-white'"
            @click="navigateTo(`/transactions/credit-memos/${cm.id}`)">
            <td class="px-4 py-3 font-mono">{{ cm.id }}</td>
            <td class="px-4 py-3">{{ formatDate(cm.cm_date) }}</td>
            <td class="px-4 py-3">{{ cm.customer?.name || cm.company || '—' }}</td>
            <td class="px-4 py-3 text-center">
              <span class="rounded px-1.5 py-0.5 text-xs" :class="cm.doc_type === 'GOOD' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'">
                {{ returnTypeLabel(cm.doc_type) }}
              </span>
            </td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(cm.cm_amount) }}</td>
            <td class="px-4 py-3 text-left">
              <SharedDocStatusBadge v-if="cm.doc_status_name" :doc-status="cm.doc_status_name" />
            </td>
            <td class="px-4 py-3 text-left">
              <SharedPayStatusBadge v-if="cm.pay_status_name" :pay-status="cm.pay_status_name" />
            </td>
          </tr>
          <tr v-if="!isLoading && records.length === 0">
            <td colspan="7" class="px-4 py-8 text-center text-black/40">No credit memos found.</td>
          </tr>
        </tbody>
      </table>
    </UIScrollArea>

    <div class="mt-2 shrink-0">
      <UIPagination
        v-if="pagination"
        :current-page="pagination.currentPage"
        :last-page="pagination.lastPage"
        :total="pagination.total"
        :from="pagination.from ?? 0"
        :to="pagination.to ?? 0"
        @update:current-page="params.page = $event" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhPlus } from "@phosphor-icons/vue";

const params = ref({
  page: 1,
  per_page: 100,
  search: '',
  doc_status_id: '',
  doc_type: '',
  pay_status_id: '',
  sort_by: 'id',
  sort_direction: 'desc',
})

const filters = ref({
  doc_status_id: [] as (string | number)[],
  doc_type: [] as (string | number)[],
  pay_status_id: [] as (string | number)[],
})

const { namesAsOptions: allDocStatusOptions } = useDocStatuses()
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) =>
    ['OPEN', 'POSTED', 'CANCELLED'].includes(o.label),
  ),
)
const docTypeOptions = [
  { value: 'B.O.', label: 'Bad Order' },
  { value: 'GOOD', label: 'Good' },
  { value: 'LOOSE', label: 'Loose' },
]
const { namesAsOptions: allPayStatusOptions } = usePayStatuses()
const payStatusOptions = computed(() =>
  allPayStatusOptions.value.filter((o) =>
    ['UNCLAIMED', 'CLAIMED'].includes(o.label),
  ),
)

const searchInput = ref('')
const debouncedSearch = refDebounced(searchInput, 300)
watch(debouncedSearch, (val) => {
  params.value.search = val
  params.value.page = 1
})

watch(filters, (val) => {
  params.value.doc_status_id = val.doc_status_id.join(',')
  params.value.doc_type = val.doc_type.join(',')
  params.value.pay_status_id = val.pay_status_id.join(',')
  params.value.page = 1
}, { deep: true })

const { records, pagination, isLoading, isFetching } = useCrud('credit-memos', params)

function handleSort(column: string, direction: string) {
  params.value.sort_by = column
  params.value.sort_direction = direction
  params.value.page = 1
}

const { formatCurrency, formatDate } = useFormatters()
</script>
