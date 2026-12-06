<template>
  <div class="flex flex-col min-h-0 px-2 pb-4 bg-white rounded-lg border border-black/10">
    <div v-if="isLoading" class="py-12 text-center text-black/40">Loading...</div>

    <UIDataTable
      v-else
      class="min-h-0 flex-1"
      :columns="columns"
      :rows="rows"
      @add="openAdd"
      @edit="openEdit"
      @delete="confirmDelete" />

    <!-- Add/Edit Modal -->
    <UIModal
      v-model:open="formOpen"
      :title="editing ? 'Edit Supplier Discount' : 'Add Supplier Discount'"
      :confirm-label="editing ? 'Save' : 'Create'"
      :loading="isCreating || isUpdating"
      @confirm="handleSubmit">
      <form class="space-y-4" @submit.prevent="handleSubmit">
        <SharedSelectSupplier v-model="form.supplier_id" />

        <!-- Legacy CUSTDISC "Discount Type": a rate cascade, or one peso figure. -->
        <div class="grid grid-cols-3 gap-3">
          <UISelect
            v-model="form.legacy_disc_code"
            label="Discount Type"
            :options="[
              { value: 1, label: 'Percent' },
              { value: 2, label: 'Amount' },
            ]" />
          <UINumberInput
            v-if="isAmount"
            v-model="form.discount_amount"
            label="Amount Discount (₱)"
            step="0.01"
            class="col-span-2" />
        </div>

        <div v-if="!isAmount" class="grid grid-cols-5 gap-3">
          <UINumberInput v-model="form.discount_1" label="Disc 1 (%)" step="0.01" />
          <UINumberInput v-model="form.discount_2" label="Disc 2 (%)" step="0.01" />
          <UINumberInput v-model="form.discount_3" label="Disc 3 (%)" step="0.01" />
          <UINumberInput v-model="form.discount_4" label="Disc 4 (%)" step="0.01" />
          <UINumberInput v-model="form.discount_5" label="Disc 5 (%)" step="0.01" />
        </div>

        <div class="grid grid-cols-3 gap-3">
          <UINumberInput v-if="!isAmount" v-model="form.discount_additional" label="Add'l (%)" step="0.01" />
          <UIInput v-model="form.discount_tag" label="Tag" maxlength="10" />
          <UISelect
            v-model="form.funding_source"
            label="Funding"
            :options="[
              { value: 'SUPPLIER', label: 'Supplier' },
              { value: 'INHOUSE', label: 'In-house' },
            ]"
            placeholder="Select..." />
        </div>

        <!-- Legacy "Tag/Untag Promo Discount": a dated agreement, applied only
             inside its window; leave a date blank for an open end. -->
        <div class="grid grid-cols-3 gap-3 items-end">
          <UICheckbox v-model="form.promo_tag" label="Promo discount" />
          <template v-if="form.promo_tag">
            <UIDatePicker v-model="form.start_date" label="Starts" />
            <UIDatePicker v-model="form.end_date" label="Ends" />
          </template>
        </div>

        <p v-if="formError" class="text-sm text-red-600">{{ formError }}</p>
      </form>
    </UIModal>

    <!-- Delete Confirmation -->
    <UIModal
      v-model:open="deleteOpen"
      title="Delete Supplier Discount"
      confirm-label="Delete"
      :loading="isRemoving"
      @confirm="handleDelete">
      <p class="text-sm text-black/60">
        Remove this supplier discount? This action cannot be undone.
      </p>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { h } from "vue";
import { keepPreviousData, useQuery } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const props = defineProps<{ customerId: string | number }>();

const { $api } = useNuxtApp();
const { create, isCreating, update, isUpdating, remove, isRemoving } =
  useCustomerDiscountMutations();

const { data, isLoading } = useQuery<Record<string, any>>({
  // Prefix ['crud','customer-discounts'] so useEntityMutations invalidation refetches this.
  queryKey: ["crud", "customer-discounts", computed(() => String(props.customerId))],
  queryFn: () => $api(`/customer-discounts?customer_id=${props.customerId}&per_page=200`),
  placeholderData: keepPreviousData,
});

const rows = computed(() => data.value?.data ?? []);

const pct = (v: unknown) => {
  const n = Number(v);
  return n
    ? h("div", { class: "text-right tabular-nums" }, `${n.toFixed(2)}%`)
    : h("div", { class: "text-right text-black/25" }, "—");
};

const peso = (v: unknown) => {
  const n = Number(v);
  return n
    ? h("div", { class: "text-right tabular-nums" }, `₱${n.toFixed(2)}`)
    : h("div", { class: "text-right text-black/25" }, "—");
};

const columns: ColumnDef<Record<string, any>, any>[] = [
  {
    id: "supplier",
    header: "Supplier",
    accessorFn: (r) => r.supplier?.name ?? r.supplier_name ?? "—",
    cell: ({ getValue, row }) =>
      h("div", { class: "min-w-0" }, [
        h("div", { class: "truncate" }, String(getValue() ?? "—")),
        row.original.supplier?.code
          ? h("div", { class: "text-xs text-black/40 font-mono" }, row.original.supplier.code)
          : null,
      ]),
  },
  { accessorKey: "discount_1", header: "D1", cell: ({ getValue }) => pct(getValue()) },
  { accessorKey: "discount_2", header: "D2", cell: ({ getValue }) => pct(getValue()) },
  { accessorKey: "discount_3", header: "D3", cell: ({ getValue }) => pct(getValue()) },
  { accessorKey: "discount_4", header: "D4", cell: ({ getValue }) => pct(getValue()) },
  { accessorKey: "discount_5", header: "D5", cell: ({ getValue }) => pct(getValue()) },
  { accessorKey: "discount_additional", header: "Add'l", cell: ({ getValue }) => pct(getValue()) },
  { accessorKey: "discount_amount", header: "Amount", cell: ({ getValue }) => peso(getValue()) },
  {
    id: "promo",
    header: "Promo",
    accessorFn: (r) => Number(r.promo_tag) === 1,
    cell: ({ getValue, row }) =>
      getValue()
        ? h("div", { class: "text-xs" }, [
            h("div", "Promo"),
            row.original.start_date || row.original.end_date
              ? h("div", { class: "text-black/40" }, `${row.original.start_date ?? "…"} → ${row.original.end_date ?? "…"}`)
              : null,
          ])
        : h("div", { class: "text-black/25" }, "—"),
  },
  {
    accessorKey: "discount_tag",
    header: "Tag",
    cell: ({ getValue }) => h("span", { class: "font-mono text-xs" }, String(getValue() ?? "—")),
  },
  { accessorKey: "funding_source", header: "Funding", cell: ({ getValue }) => String(getValue() ?? "—") },
];

const formOpen = ref(false);
const deleteOpen = ref(false);
const editing = ref<Record<string, any> | null>(null);
const deletingRow = ref<Record<string, any> | null>(null);
const formError = ref("");

const emptyForm = () => ({
  supplier_id: null as number | null,
  legacy_disc_code: 1,
  discount_amount: null,
  promo_tag: false,
  start_date: "",
  end_date: "",
  discount_1: null,
  discount_2: null,
  discount_3: null,
  discount_4: null,
  discount_5: null,
  discount_additional: null,
  discount_tag: "",
  funding_source: "",
});
const form = ref<Record<string, any>>(emptyForm());
const isAmount = computed(() => Number(form.value.legacy_disc_code) === 2);

function openAdd() {
  editing.value = null;
  form.value = emptyForm();
  formError.value = "";
  formOpen.value = true;
}

function openEdit(row: Record<string, any>) {
  editing.value = row;
  form.value = {
    supplier_id: row.supplier_id ?? null,
    legacy_disc_code: Number(row.legacy_disc_code) === 2 ? 2 : 1,
    discount_amount: row.discount_amount,
    promo_tag: Number(row.promo_tag) === 1,
    start_date: row.start_date ?? "",
    end_date: row.end_date ?? "",
    discount_1: row.discount_1,
    discount_2: row.discount_2,
    discount_3: row.discount_3,
    discount_4: row.discount_4,
    discount_5: row.discount_5,
    discount_additional: row.discount_additional,
    discount_tag: row.discount_tag ?? "",
    funding_source: row.funding_source ?? "",
  };
  formError.value = "";
  formOpen.value = true;
}

function confirmDelete(row: Record<string, any>) {
  deletingRow.value = row;
  deleteOpen.value = true;
}

async function handleSubmit() {
  formError.value = "";
  const amount = isAmount.value;
  const payload = {
    customer_id: props.customerId,
    supplier_id: form.value.supplier_id || null,
    legacy_disc_code: amount ? 2 : 1,
    // The other type's figures are cleared so a row is one thing or the other.
    discount_amount: amount ? form.value.discount_amount : null,
    promo_tag: form.value.promo_tag ? 1 : 0,
    start_date: form.value.promo_tag ? form.value.start_date || null : null,
    end_date: form.value.promo_tag ? form.value.end_date || null : null,
    discount_1: amount ? null : form.value.discount_1,
    discount_2: amount ? null : form.value.discount_2,
    discount_3: amount ? null : form.value.discount_3,
    discount_4: amount ? null : form.value.discount_4,
    discount_5: amount ? null : form.value.discount_5,
    discount_additional: amount ? null : form.value.discount_additional,
    discount_tag: form.value.discount_tag || null,
    funding_source: form.value.funding_source || null,
  };
  try {
    if (editing.value) {
      await update({ id: editing.value.id, payload });
    } else {
      await create(payload);
    }
    formOpen.value = false;
  } catch (err: any) {
    formError.value = err?.data?.message || err?.message || "An error occurred.";
  }
}

async function handleDelete() {
  if (!deletingRow.value) return;
  try {
    await remove(deletingRow.value.id);
  } finally {
    deleteOpen.value = false;
  }
}
</script>
