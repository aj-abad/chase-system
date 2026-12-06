<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <h1 class="text-lg font-semibold">Suppliers</h1>
      <UIButton @click="navigateTo('/suppliers/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs font-stretch-normal">Create new</span>
      </UIButton>
    </header>

    <div class="mb-2 flex flex-wrap items-end gap-3 shrink-0">
      <UIInput
        v-model="searchInput"
        sr-only
        label="Search"
        type="text"
        container-class="w-64"
        placeholder="Search code, name..."
        class="bg-white text-xs placeholder:truncate" />
      <UIMultiSelect
        v-model="filters.status"
        label="Status"
        :options="[{ value: 'ACTIVE', label: 'Active' }, { value: 'INACTIVE', label: 'Inactive' }]" />
    </div>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table class="w-full text-xs transition-opacity duration-150" :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="code" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Code</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="name" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Name</UISortHeader>
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader column="contact_person" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Contact Person</UISortHeader>
            </th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader column="terms" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Terms</UISortHeader>
            </th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader column="credit_limit" :sort-by="params.sort_by" :sort-direction="params.sort_direction" @sort="handleSort">Credit Limit</UISortHeader>
            </th>
            <th class="px-4 py-3 text-center font-medium text-black/60">Status</th>
            <th class="w-24 px-4 py-3 text-right font-medium text-black/60">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="7" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="supplier in records"
            :key="supplier.id"
            class="bg-white border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            @click="navigateTo(`/suppliers/${supplier.id}`)">
            <td class="px-4 py-3 font-mono text-xs">{{ supplier.code }}</td>
            <td class="px-4 py-3">{{ supplier.name }}</td>
            <td class="px-4 py-3 text-black/60">{{ supplier.contact_person }}</td>
            <td class="px-4 py-3 text-right">{{ supplier.terms ?? '—' }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(supplier.credit_limit) }}</td>
            <td class="px-4 py-3 text-center">
              <span class="inline-flex items-center gap-1.5 text-xs">
                <span class="size-1.5 rounded-full" :class="supplier.status === 'ACTIVE' ? 'bg-emerald-500' : 'bg-black/20'" />
                {{ supplier.status }}
              </span>
            </td>
            <td class="px-4 py-3 text-right" @click.stop>
              <button class="mr-2 cursor-pointer text-black/40 hover:text-black" @click="navigateTo(`/suppliers/${supplier.id}`)">
                <PhPencilSimple class="size-4" />
              </button>
              <button class="cursor-pointer text-black/40 hover:text-red-600" @click="confirmDelete(supplier)">
                <PhTrash class="size-4" />
              </button>
            </td>
          </tr>
          <tr v-if="!isLoading && records.length === 0">
            <td colspan="7" class="px-4 py-8 text-center text-black/40">No suppliers found.</td>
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

    <UIModal
      v-model:open="deleteModal"
      title="Delete Supplier"
      :description="`Are you sure you want to delete supplier '${supplierToDelete?.code}'?`"
      confirm-label="Delete"
      :loading="isDeleting"
      @confirm="handleDelete" />
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhPencilSimple, PhTrash } from "@phosphor-icons/vue";

const params = ref({
  page: 1,
  per_page: 100,
  search: '',
  status: '',
  sort_by: '',
  sort_direction: '',
})

const filters = ref({ status: [] as (string | number)[] })

const searchInput = ref('')
const debouncedSearch = refDebounced(searchInput, 300)
watch(debouncedSearch, (val) => {
  params.value.search = val
  params.value.page = 1
})

watch(filters, (val) => {
  params.value.status = val.status.join(',')
  params.value.page = 1
}, { deep: true })

const { records, pagination, isLoading, isFetching, remove, isDeleting } = useCrud('suppliers', params)

const deleteModal = ref(false)
const supplierToDelete = ref<Record<string, any> | null>(null)

function confirmDelete(supplier: Record<string, any>) {
  supplierToDelete.value = supplier
  deleteModal.value = true
}

async function handleDelete() {
  if (supplierToDelete.value) {
    await remove(supplierToDelete.value.id)
    deleteModal.value = false
    supplierToDelete.value = null
  }
}

function handleSort(column: string, direction: string) {
  params.value.sort_by = column
  params.value.sort_direction = direction
  params.value.page = 1
}

const { formatCurrency } = useFormatters()
</script>
