<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/lookup-data" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Maintenance
        </NuxtLink>
        <span class="text-black/20 text-sm pointer-events-none" aria-hidden="true"> / </span>
        <h1 class="font-semibold">{{ config.name }}</h1>
      </div>
      <UIButton v-if="!config.readonly" size="sm" @click="openAdd">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <!--
      `readonly` disables the table's built-in row-selection UI, which we don't
      use here — records are edited by clicking a row and deleted via the
      per-row trash button (the __actions column below).
    -->
    <UIServerDataTable
      v-model:params="params"
      readonly
      :table-id="`lookup-${config.endpoint}`"
      :columns="tableColumns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :on-row-click="config.readonly ? undefined : openEdit">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          :placeholder="`Search ${config.name.toLowerCase()}...`"
          class="bg-white text-xs placeholder:truncate" />
      </template>

      <template #cell-__actions="{ row }">
        <button
          type="button"
          class="cursor-pointer text-black/40 hover:text-red-600"
          title="Delete"
          @mousedown.stop
          @click.stop="confirmDelete(row)">
          <PhTrash class="size-4" />
        </button>
      </template>

      <template #empty>No records found.</template>
    </UIServerDataTable>

    <!-- Add/Edit Modal -->
    <UIModal
      v-model:open="formOpen"
      :title="editing ? `Edit ${config.name}` : `Add ${config.name}`"
      :confirm-label="editing ? 'Save' : 'Create'"
      :loading="isCreating || isUpdating"
      @confirm="handleSubmit">
      <form class="space-y-4" @submit.prevent="handleSubmit">
        <template v-for="field in config.fields" :key="field.key">
          <!--
            Server-issued codes: read-only, and stripped from the payload in
            handleSubmit. On create there is nothing to show yet, so say so.
          -->
          <UIReadOnlyField
            v-if="field.generated"
            :label="field.label"
            :value="editing ? editing[field.key] : 'Assigned on save'" />
          <UISelect
            v-else-if="field.type === 'select'"
            v-model="form[field.key]"
            :label="field.label"
            :options="getFieldOptions(field)"
            :required="field.required" />
          <UICheckbox
            v-else-if="field.type === 'boolean'"
            v-model="form[field.key]"
            :label="field.label" />
          <UINumberInput
            v-else-if="field.type === 'number'"
            v-model="form[field.key]"
            :label="field.label"
            :step="field.step"
            :required="field.required" />
          <UIInput
            v-else
            v-model="form[field.key]"
            :label="field.label"
            :required="field.required"
            :maxlength="field.maxlength" />
        </template>

        <p v-if="formError" class="text-sm text-red-600">{{ formError }}</p>
      </form>
    </UIModal>

    <!-- Delete Confirmation Modal -->
    <UIModal
      v-model:open="deleteOpen"
      title="Delete Record"
      confirm-label="Delete"
      :loading="isDeleting"
      @confirm="handleDelete">
      <p class="text-sm text-black/60">
        Are you sure you want to delete this record? This action cannot be undone.
      </p>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { h } from "vue";
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { ColumnDef } from "@tanstack/vue-table";
import type { LookupTableConfig } from "~/config/lookupTables";
import type { SelectOption } from "~/components/UI/Select.vue";
import { useQuery } from "@tanstack/vue-query";

const props = defineProps<{
  config: LookupTableConfig;
}>();

const { $api } = useNuxtApp();

// Server-driven params (URL-synced, like the transaction list pages).
// `show_all` is the maintenance "manage everything" flag — SalesmanController
// includes inactive rows only when it is set; other endpoints ignore it.
const params = useUrlSyncedParams({
  page: 1,
  per_page: 100,
  search: "",
  sort_by: "",
  sort_direction: "",
  show_all: 1,
});

const searchInput = ref((params.value.search as string) ?? "");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (val) => {
  params.value.search = val;
  params.value.page = 1;
});

const {
  records,
  pagination,
  isLoading,
  isFetching,
  create,
  isCreating,
  update,
  isUpdating,
  remove,
  isDeleting,
} = useCrud(props.config.endpoint, params);

// Render boolean columns as a status dot + Yes/No (the raw 0/1 is meaningless),
// and append a per-row delete column for editable tables.
const tableColumns = computed<ColumnDef<Record<string, any>, any>[]>(() => {
  const cols: ColumnDef<Record<string, any>, any>[] = props.config.columns.map((col) =>
    col.meta?.type === "boolean" ? { ...col, cell: booleanCell } : col,
  );
  if (!props.config.readonly) {
    cols.push({
      id: "__actions",
      header: "",
      enableSorting: false,
      enableResizing: false,
      meta: { thClass: "w-[8ch]", tdClass: "w-[8ch] text-right" },
    });
  }
  return cols;
});

function booleanCell(info: { getValue: () => unknown }) {
  const v = info.getValue();
  return h("span", { class: "inline-flex items-center gap-1.5 text-xs" }, [
    h("span", { class: `size-1.5 rounded-full ${v ? "bg-emerald-500" : "bg-black/20"}` }),
    v ? "Yes" : "No",
  ]);
}

// Load options for select fields that reference other lookup tables.
const dynamicOptions = ref<Record<string, SelectOption[]>>({});

for (const field of props.config.fields) {
  if (field.type === "select" && field.optionsEndpoint) {
    const endpoint = field.optionsEndpoint;
    const labelKey = field.optionsLabelKey ?? "name";
    const valueKey = field.optionsValueKey ?? "id";
    const { data } = useQuery<Record<string, any>[]>({
      queryKey: ["lookup", endpoint],
      queryFn: () => $api(`/${endpoint}`),
    });
    watchEffect(() => {
      if (data.value) {
        dynamicOptions.value[endpoint] = data.value.map((item) => ({
          value: item[valueKey],
          label: item[labelKey] ?? `#${item[valueKey]}`,
        }));
      }
    });
  }
}

function getFieldOptions(field: (typeof props.config.fields)[number]): SelectOption[] {
  if (field.options) return field.options;
  if (field.optionsEndpoint) return dynamicOptions.value[field.optionsEndpoint] ?? [];
  return [];
}

const formOpen = ref(false);
const deleteOpen = ref(false);
const editing = ref<Record<string, any> | null>(null);
const deletingRow = ref<Record<string, any> | null>(null);
const form = ref<Record<string, any>>({});
const formError = ref("");

function resetForm() {
  form.value = {};
  props.config.fields.forEach((field) => {
    form.value[field.key] = field.type === "boolean" ? false : "";
  });
  formError.value = "";
}

function openAdd() {
  editing.value = null;
  resetForm();
  formOpen.value = true;
}

function openEdit(row: Record<string, any>) {
  editing.value = row;
  form.value = {};
  props.config.fields.forEach((field) => {
    form.value[field.key] = row[field.key] ?? (field.type === "boolean" ? false : "");
  });
  formError.value = "";
  formOpen.value = true;
}

function confirmDelete(row: Record<string, any>) {
  deletingRow.value = row;
  deleteOpen.value = true;
}

// Generated fields are display-only — the server owns them, so they never go
// back over the wire (on update they would otherwise pin the existing value and
// defeat a mirrored code following its name).
function payload() {
  const generated = new Set(
    props.config.fields.filter((field) => field.generated).map((field) => field.key),
  );
  return Object.fromEntries(Object.entries(form.value).filter(([key]) => !generated.has(key)));
}

async function handleSubmit() {
  formError.value = "";
  try {
    if (editing.value) {
      await update({ id: editing.value.id, ...payload() });
    } else {
      await create(payload());
    }
    formOpen.value = false;
  } catch (err: any) {
    const message = err?.data?.message || err?.message || "An error occurred.";
    formError.value = message;
  }
}

async function handleDelete() {
  if (!deletingRow.value) return;
  try {
    await remove(deletingRow.value.id);
    deleteOpen.value = false;
  } catch {
    // Error is surfaced by the global mutation error handler; just close.
    deleteOpen.value = false;
  }
}
</script>
