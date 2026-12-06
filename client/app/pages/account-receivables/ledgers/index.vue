<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div>
        <h1 class="text-lg font-semibold">AR Ledgers</h1>
      </div>
      <UIButton @click="navigateTo('/account-receivables/ledgers/new')" size="sm">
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
        placeholder="Search doc#, collector..."
        class="bg-white text-xs placeholder:truncate" />
      <UIMultiSelect v-model="filters.status" label="Status" :options="statusOptions" />
      <div class="w-44">
        <UISelect v-model="filters.collection" label="Collection" :options="collectionOptions" />
      </div>
      <UIDateRangePicker v-model="dateRange" label="Date range" />
    </div>

    <TransactionSelectionBar
      v-model:selected-ids="selectedIds"
      endpoint="ar-ledgers"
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
              <UISortHeader column="created_at" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Date</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="collector_code" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Collector</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Route</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader column="total_si" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Total SI</UISortHeader>
            </th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader column="total_collection" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Collection</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">ARP #</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">RS #</th>
            <th class="px-4 py-3 text-center font-medium text-black/60">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="10" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="arl in records"
            :key="arl.id"
            class="border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            :class="arl.status === 'POSTED' ? 'bg-blue-50/50' : arl.status === 'CANCELLED' ? 'bg-zinc-50/50 opacity-60' : 'bg-white'"
            @click="navigateTo(`/account-receivables/ledgers/${arl.id}`)">
            <td class="px-4 py-3" @click.stop>
              <input
                type="checkbox"
                :aria-label="`Select document #${arl.id}`"
                class="size-4 align-middle accent-black"
                :checked="selectedIds.includes(String(arl.id))"
                :disabled="isFetching"
                @change="toggle(arl.id, ($event.target as HTMLInputElement).checked)" />
            </td>
            <td class="px-4 py-3 font-mono">{{ arl.id }}</td>
            <td class="px-4 py-3">{{ formatDate(arl.created_at) }}</td>
            <td class="px-4 py-3">{{ arl.collector_code }}</td>
            <td class="px-4 py-3">{{ arl.route || '—' }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(arl.total_si) }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(arl.total_collection) }}</td>
            <td class="px-4 py-3 font-mono">{{ arl.arp_no || '—' }}</td>
            <td class="px-4 py-3 font-mono">{{ arl.rs_no || '—' }}</td>
            <td class="px-4 py-3 text-center">
              <span class="inline-flex items-center gap-1.5 text-xs">
                <span class="size-1.5 rounded-full" :class="arl.status === 'POSTED' ? 'bg-blue-500' : arl.status === 'CANCELLED' ? 'bg-black/20' : 'bg-amber-500'" />
                {{ arl.status }}
              </span>
            </td>
          </tr>
          <tr v-if="!isLoading && records.length === 0">
            <td colspan="10" class="px-4 py-8 text-center text-black/40">No AR ledgers found.</td>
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
  status: '',
  has_payment: '',
  date_from: '',
  date_to: '',
  sort_by: 'id',
  sort_direction: 'desc',
})

const filters = ref({
  status: [] as (string | number)[],
  // Legacy's "No AR Payment" inquiry, as the third state of one control: a
  // ledger either has been collected against or has not.
  collection: 'all' as string | number | null,
})

const collectionOptions = [
  { value: 'all', label: 'All' },
  { value: '1', label: 'With payment' },
  { value: '0', label: 'No AR payment' },
]

const dateRange = ref({ start: undefined, end: undefined }) as Ref<DateRange>

const statusOptions = [
  { value: 'OPEN', label: 'Open' },
  { value: 'POSTED', label: 'Posted' },
  { value: 'CANCELLED', label: 'Cancelled' },
]

const searchInput = ref('')
const debouncedSearch = refDebounced(searchInput, 300)
watch(debouncedSearch, (val) => {
  params.value.search = val
  params.value.page = 1
})

watch(filters, (val) => {
  params.value.status = val.status.join(',')
  // Absent means "all" — the server only applies the filter when it is sent.
  params.value.has_payment = val.collection === '1' || val.collection === '0' ? val.collection : ''
  params.value.page = 1
}, { deep: true })

watch(dateRange, (val) => {
  params.value.date_from = val.start ? `${val.start.year}-${String(val.start.month).padStart(2, '0')}-${String(val.start.day).padStart(2, '0')}` : ''
  params.value.date_to = val.end ? `${val.end.year}-${String(val.end.month).padStart(2, '0')}-${String(val.end.day).padStart(2, '0')}` : ''
  params.value.page = 1
}, { deep: true })

const { records, pagination, isLoading, isFetching } = useCrud('ar-ledgers', params)
const { selectedIds, allSelected, someSelected, toggle, togglePage } = useDocumentSelection(records)

function handleSort(column: string, direction: string) {
  params.value.sort_by = column
  params.value.sort_direction = direction
  params.value.page = 1
}

const { formatCurrency, formatDate } = useFormatters()
</script>
