<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div>
        <NuxtLink to="/cashier" class="text-xs text-black/40 hover:text-black/60">Cashier</NuxtLink>
        <h1 class="text-lg font-semibold">Cashier Deposits</h1>
      </div>
      <UIButton @click="navigateTo('/cashier/deposits/new')" size="sm">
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
        placeholder="Search doc#, account, reference..."
        class="bg-white text-xs placeholder:truncate" />
      <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
      <UIDateRangePicker v-model="dateRange" label="Date range" />
    </div>

    <TransactionSelectionBar
      v-model:selected-ids="selectedIds"
      endpoint="cashier-deposits"
      :rows-length="records.length" />

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table class="w-full text-xs transition-opacity duration-150" :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 w-12">
              <input
                type="checkbox"
                aria-label="Select all documents on this page"
                class="size-4 align-middle accent-black"
                :checked="allSelected"
                :indeterminate="someSelected"
                :disabled="isFetching || records.length === 0"
                @change="togglePage(($event.target as HTMLInputElement).checked)" />
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="id" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Doc #</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="deposit_date" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Date</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="deposit_account" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Account</UISortHeader>
            </th>
            <th class="px-4 py-3 text-center font-medium text-black/60">
              <UISortHeader column="deposit_type" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Type</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Reference</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader column="amount" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Amount</UISortHeader>
            </th>
            <th class="px-4 py-3 text-center font-medium text-black/60">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="8" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="dep in records"
            :key="dep.id"
            class="border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            :class="dep.doc_status_name === 'POSTED' ? 'bg-blue-50/50' : 'bg-white'"
            @click="navigateTo(`/cashier/deposits/${dep.id}`)">
            <td class="px-4 py-3" @click.stop>
              <input
                type="checkbox"
                :aria-label="`Select document #${dep.id}`"
                class="size-4 align-middle accent-black"
                :checked="selectedIds.includes(String(dep.id))"
                :disabled="isFetching"
                @change="toggle(dep.id, ($event.target as HTMLInputElement).checked)" />
            </td>
            <td class="px-4 py-3 font-mono">{{ dep.id }}</td>
            <td class="px-4 py-3">{{ formatDate(dep.deposit_date) }}</td>
            <td class="px-4 py-3">{{ dep.deposit_account }}</td>
            <td class="px-4 py-3 text-center">
              <span class="rounded px-1.5 py-0.5 text-xs" :class="dep.deposit_type === 'Cash' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'">
                {{ dep.deposit_type }}
              </span>
            </td>
            <td class="px-4 py-3">{{ dep.deposit_reference }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(dep.amount) }}</td>
            <td class="px-4 py-3 text-center">
              <span class="inline-flex items-center gap-1.5 text-xs">
                <span class="size-1.5 rounded-full" :class="dep.doc_status_name === 'POSTED' ? 'bg-blue-500' : 'bg-amber-500'" />
                {{ dep.doc_status_name }}
              </span>
            </td>
          </tr>
          <tr v-if="!isLoading && records.length === 0">
            <td colspan="8" class="px-4 py-8 text-center text-black/40">No deposits found.</td>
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
import type { DateRange } from 'reka-ui'

const params = ref({
  page: 1,
  per_page: 100,
  search: '',
  doc_status_id: '',
  date_from: '',
  date_to: '',
  sort_by: 'id',
  sort_direction: 'desc',
})

const filters = ref({
  doc_status_id: [] as (string | number)[],
})

const dateRange = ref({ start: undefined, end: undefined }) as Ref<DateRange>

const { namesAsOptions: allDocStatusOptions } = useDocStatuses()
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) =>
    ['OPEN', 'POSTED'].includes(o.label),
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
  params.value.page = 1
}, { deep: true })

watch(dateRange, (val) => {
  params.value.date_from = val.start ? `${val.start.year}-${String(val.start.month).padStart(2, '0')}-${String(val.start.day).padStart(2, '0')}` : ''
  params.value.date_to = val.end ? `${val.end.year}-${String(val.end.month).padStart(2, '0')}-${String(val.end.day).padStart(2, '0')}` : ''
  params.value.page = 1
}, { deep: true })

const { records, pagination, isLoading, isFetching } = useCrud('cashier-deposits', params)
const { selectedIds, allSelected, someSelected, toggle, togglePage } = useDocumentSelection(records)

function handleSort(column: string, direction: string) {
  params.value.sort_by = column
  params.value.sort_direction = direction
  params.value.page = 1
}

const { formatCurrency, formatDate } = useFormatters()
</script>
