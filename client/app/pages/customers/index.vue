<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <h1 class="text-lg font-semibold">Customers</h1>
      <UIButton @click="navigateTo('/customers/new')" size="sm">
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
        :options="[
          { value: 'ACTIVE', label: 'Active' },
          { value: 'INACTIVE', label: 'Inactive' },
          { value: 'SUSPENDED', label: 'Suspended' },
        ]" />
      <UIMultiSelect v-model="filters.customer_group_id" label="Group" :options="groupOptions" />
      <UIMultiSelect v-model="filters.customer_type_id" label="Type" :options="typeOptions" />
      <UIMultiSelect v-model="filters.salesman_id" label="Salesman" :options="salesmanOptions" />
    </div>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table
        class="w-full text-xs transition-opacity duration-150"
        :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader
                column="code"
                :sort-by="params.sort_by"
                :sort-direction="params.sort_direction"
                @sort="handleSort"
                >Code</UISortHeader
              >
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader
                column="name"
                :sort-by="params.sort_by"
                :sort-direction="params.sort_direction"
                @sort="handleSort"
                >Name</UISortHeader
              >
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader
                column="salesman"
                :sort-by="params.sort_by"
                :sort-direction="params.sort_direction"
                @sort="handleSort"
                >Salesman</UISortHeader
              >
            </th>
            <th class="px-4 py-3 text-left font-medium text-black/60">
              <UISortHeader
                column="customer_group_id"
                :sort-by="params.sort_by"
                :sort-direction="params.sort_direction"
                @sort="handleSort"
                >Group</UISortHeader
              >
            </th>
            <th class="px-4 py-3 text-center font-medium text-black/60">
              <UISortHeader
                column="price_matrix"
                :sort-by="params.sort_by"
                :sort-direction="params.sort_direction"
                @sort="handleSort"
                >Price Lvl</UISortHeader
              >
            </th>
            <th class="px-4 py-3 text-right font-medium text-black/60">
              <UISortHeader
                column="updated_at"
                :sort-by="params.sort_by"
                :sort-direction="params.sort_direction"
                @sort="handleSort"
                >Last Updated</UISortHeader
              >
            </th>
            <th class="px-4 py-3 text-center font-medium text-black/60">Status</th>
            <th class="w-24 px-4 py-3 text-right font-medium text-black/60">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="8" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="customer in records"
            :key="customer.id"
            class="bg-white border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            @click="navigateTo(`/customers/${customer.id}`)">
            <td class="px-4 py-3 font-mono text-xs">{{ customer.code }}</td>
            <td class="px-4 py-3">{{ customer.name }}</td>
            <td class="px-4 py-3 text-black/60">{{ customer.salesman?.name }}</td>
            <td class="px-4 py-3 text-black/60">{{ customer.customer_group?.name }}</td>
            <td class="px-4 py-3 text-center">{{ customer.price_matrix }}</td>
            <td class="px-4 py-3 text-right text-black/40">{{ timeAgo(customer.updated_at) }}</td>
            <td class="px-4 py-3 text-center">
              <span class="inline-flex items-center gap-1.5 text-xs">
                <span
                  class="size-1.5 rounded-full"
                  :class="{
                    'bg-emerald-500': customer.status === 'ACTIVE',
                    'bg-black/20': customer.status === 'INACTIVE',
                    'bg-amber-500': customer.status === 'SUSPENDED',
                  }" />
                {{ customer.status }}
              </span>
            </td>
            <td class="px-4 py-3 text-right" @click.stop>
              <button
                class="mr-2 cursor-pointer text-black/40 hover:text-black"
                @click="navigateTo(`/customers/${customer.id}`)">
                <PhPencilSimple class="size-4" />
              </button>
              <button
                class="cursor-pointer text-black/40 hover:text-red-600"
                @click="confirmDelete(customer)">
                <PhTrash class="size-4" />
              </button>
            </td>
          </tr>
          <tr v-if="!isLoading && records.length === 0">
            <td colspan="8" class="px-4 py-8 text-center text-black/40">No customers found.</td>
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
      title="Delete Customer"
      :description="`Are you sure you want to delete customer '${customerToDelete?.code}'?`"
      confirm-label="Delete"
      :loading="isDeleting"
      @confirm="handleDelete" />
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhPencilSimple, PhTrash } from "@phosphor-icons/vue";
import { formatDistanceToNow } from "date-fns";

function timeAgo(date: string | null) {
  if (!date) return "—";
  return formatDistanceToNow(new Date(date), { addSuffix: true });
}

const params = ref({
  page: 1,
  per_page: 100,
  search: "",
  status: "",
  customer_group_id: "",
  customer_type_id: "",
  salesman_id: "",
  sort_by: "updated_at",
  sort_direction: "desc",
});

const filters = ref({
  status: [] as (string | number)[],
  customer_group_id: [] as (string | number)[],
  customer_type_id: [] as (string | number)[],
  salesman_id: [] as (string | number)[],
});

const searchInput = ref("");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (val) => {
  params.value.search = val;
  params.value.page = 1;
});

watch(
  filters,
  (val) => {
    params.value.status = val.status.join(",");
    params.value.customer_group_id = val.customer_group_id.join(",");
    params.value.customer_type_id = val.customer_type_id.join(",");
    params.value.salesman_id = val.salesman_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching, remove, isDeleting } = useCrud(
  "customers",
  params,
);

const { records: groups } = useLookup("customer-groups");
const { records: types } = useLookup("customer-types");
const activeFilter = ref({ is_active: [1] });
const { records: salesmen } = useLookup("salesmen", activeFilter);

const groupOptions = computed(() =>
  groups.value.map((g: any) => ({ value: String(g.id), label: g.name || g.code })),
);
const typeOptions = computed(() =>
  types.value.map((t: any) => ({ value: String(t.id), label: t.name || t.code })),
);
const salesmanOptions = computed(() =>
  salesmen.value.map((s: any) => ({ value: String(s.id), label: s.name || s.code })),
);

function handleSort(column: string, direction: string) {
  params.value.sort_by = column;
  params.value.sort_direction = direction;
  params.value.page = 1;
}

const deleteModal = ref(false);
const customerToDelete = ref<Record<string, any> | null>(null);

function confirmDelete(customer: Record<string, any>) {
  customerToDelete.value = customer;
  deleteModal.value = true;
}

async function handleDelete() {
  if (customerToDelete.value) {
    await remove(customerToDelete.value.id);
    deleteModal.value = false;
    customerToDelete.value = null;
  }
}
</script>
