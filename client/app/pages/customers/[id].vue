<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea>
      <SharedDetailsPageTopBar entityName="Customer" :rawEntityData="customer">
        <template #back-button>
          <UIBackButton to="/customers" />
        </template>
        <template #extra-details>
          <span class="text-sm text-black/60 mr-2">{{ form.name }}</span>
        </template>
        <template #actions>
          <UIButton :disabled="isSaving" @click="save">
            <template #prepend><PhFloppyDisk weight="bold" /></template>
            {{ isSaving ? "Saving..." : "Save" }}
          </UIButton>
        </template>
      </SharedDetailsPageTopBar>

      <UITabs v-model="activeTab" :tabs="tabs" list-class="sticky top-18.5">
        <template #basic>
          <div class="space-y-2 px-6 pb-4">
        <UIFormSection title="Identity" :cols="3">
          <!-- The code is server-issued (C200108, C200109, …) — see CodeGeneratorService. -->
          <template #prepend>
            <div class="text-sm">
              Customer code:
              <strong class="font-medium">
                {{ isNew ? "assigned on save" : form.code || form.id }}
              </strong>
              <hr class="my-4 text-black/20" />
            </div>
          </template>
          <UIInput v-model="form.name" label="Customer Name" maxlength="40" />
          <UIInput v-model="form.contact" label="Contact Person" maxlength="50" />
          <UIInput v-model="form.email" label="Email" maxlength="60" />
          <UIInput v-model="form.tin" label="TIN" maxlength="30" />
          <UIInput v-model="form.phone_1" label="Phone 1" maxlength="20" />
          <UIInput v-model="form.phone_2" label="Phone 2" maxlength="20" />
          <UIInput v-model="form.phone_3" label="Phone 3" maxlength="20" />
          <UIInput v-model="form.account_number" label="Account Number" maxlength="25" />
          <div class="col-span-full">
            <UITextarea v-model="form.remarks" label="Remarks" maxlength="30" />
          </div>
        </UIFormSection>

        <UIFormSection title="Address" :cols="4">
          <div class="col-span-full">
            <UIInput v-model="form.address_1" label="Address Line 1" maxlength="50" />
          </div>
          <div class="col-span-full">
            <UIInput v-model="form.address_2" label="Address Line 2" maxlength="50" />
          </div>
          <UISearchableSelect
            v-model="form.area_code"
            label="Area"
            :options="areaOptions"
            placeholder="Select area..." />
          <UIInput v-model="form.zip_code" label="ZIP Code" maxlength="4" />
        </UIFormSection>

        <UIFormSection title="Classification" :cols="3">
          <UISearchableSelect
            v-model="form.salesman_id"
            label="Salesman"
            :options="salesmanOptions"
            async
            v-model:search-term="salesmanSearch"
            :is-searching="isSearchingSalesmen"
            :selected-label="selectedSalesmanLabel"
            @select="onSalesmanSelect" />
          <UISelect
            v-model="form.customer_group_id"
            label="Customer Group"
            :options="groupOptions"
            placeholder="Select..." />
          <UISelect
            v-model="form.customer_type_id"
            label="Customer Type"
            :options="typeOptions"
            placeholder="Select..." />
          <UISelect
            v-model="form.route_id"
            label="Route"
            :options="routeOptions"
            placeholder="Select route..." />
        </UIFormSection>

        <UIFormSection title="Pricing & Terms" :cols="4">
          <UISelect
            v-model="form.price_matrix"
            label="Price Matrix"
            :options="[1, 2, 3, 4, 5, 6, 7].map((n) => ({ value: n, label: `Level ${n}` }))"
            placeholder="Select..." />
          <UINumberInput v-model="form.terms" label="Terms (days)" step="1" :min="0" />
          <UIInput v-model="form.terms_description" label="Terms Description" maxlength="10" />
          <UISelect
            v-model="form.pay_type"
            label="Payment Type"
            :options="[
              { value: 'CASH', label: 'CASH' },
              { value: 'CREDIT', label: 'CREDIT' },
            ]"
            placeholder="Select..." />
          <UISelect
            v-model="form.invoicing"
            label="Invoicing"
            :options="[
              { value: 'merged', label: 'Merged' },
              { value: 'per_order', label: 'Per Order' },
            ]"
            placeholder="System default" />
          <!--
            The blanket rates. Legacy kept the per-supplier terms on a separate
            Discount tab (CUSTDISC), and the SME reading these three alone asked
            which supplier they were for — so say what they are and where the
            per-supplier rows live.
          -->
          <p class="col-span-full -mb-2 text-xs text-black/50">
            Blanket discounts (cascading). Apply to every supplier's items when
            <b>Discount Enabled</b> is on and no row on the
            <button type="button" class="underline underline-offset-2" @click="activeTab = 'supplier-discounts'">
              Supplier Discounts
            </button>
            tab names the supplier; a supplier row takes precedence. Shouldered in-house.
          </p>
          <UINumberInput v-model="form.discount_1" label="Discount 1 (%)" step="0.01" />
          <UINumberInput v-model="form.discount_2" label="Discount 2 (%)" step="0.01" />
          <UINumberInput v-model="form.discount_3" label="Discount 3 (%)" step="0.01" />
        </UIFormSection>

        <UIFormSection title="Credit" :cols="4">
          <UINumberInput v-model="form.credit_limit" label="Credit Limit" step="0.01" :min="0">
            <template #prepend>₱</template>
          </UINumberInput>
          <UIReadOnlyField label="Credit Balance" :value="form.credit_balance" format="number" />
          <UIReadOnlyField label="Credit Memo" :value="form.credit_memo" format="number" />
          <UIReadOnlyField label="Deposit" :value="form.deposit" format="number" />
        </UIFormSection>

        <UIFormSection title="Flags" :cols="4">
          <div class="col-span-full grid grid-cols-4 gap-4">
            <UISelect
              v-model="form.status"
              label="Status"
              :options="[
                { value: 'ACTIVE', label: 'Active' },
                { value: 'INACTIVE', label: 'Inactive' },
                { value: 'SUSPENDED', label: 'Suspended' },
              ]"
              placeholder="Select..." />
          </div>
          <UICheckbox v-model="form.senior" label="Senior Citizen" />
          <UICheckbox v-model="form.points_enabled" label="Points Enabled" />
          <UICheckbox v-model="form.credit_enabled" label="Credit Enabled" />
          <UICheckbox v-model="form.wholesale" label="Wholesale" />
          <UICheckbox v-model="form.discount_enabled" label="Discount Enabled" />
        </UIFormSection>

        <UIFormSection title="Penalty & Payment Schedule" :cols="4" :default-open="false">
          <UINumberInput v-model="form.penalty" label="Penalty Rate (%)" step="0.01" />
          <UINumberInput v-model="form.penalty_addon" label="Penalty Add-on" step="0.01" />
          <UINumberInput v-model="form.pay_count" label="Pay Count" step="1" />
          <UINumberInput v-model="form.sc" label="SC Discount" step="0.01" />
          <UINumberInput v-model="form.credit_range_1_from" label="Credit Range 1 From" step="1" />
          <UINumberInput v-model="form.credit_range_1_to" label="Credit Range 1 To" step="1" />
          <UINumberInput v-model="form.credit_range_2_from" label="Credit Range 2 From" step="1" />
          <UINumberInput v-model="form.credit_range_2_to" label="Credit Range 2 To" step="1" />
          <UINumberInput v-model="form.payment_schedule_1" label="Payment Schedule 1" step="1" />
          <UINumberInput v-model="form.payment_schedule_2" label="Payment Schedule 2" step="1" />
        </UIFormSection>
          </div>
        </template>
        <template #ledger>
          <CustomerLedger v-if="!isNew" :customer-id="route.params.id?.toString?.() || ''" />
        </template>
        <template #supplier-discounts>
          <CustomerSupplierDiscounts
            v-if="!isNew"
            :customer-id="route.params.id?.toString?.() || ''" />
          <!-- The tab is shown before the first save so the per-supplier terms
               are discoverable while the customer is being set up; the rows
               themselves need a customer id to hang off. -->
          <div v-else class="mx-auto max-w-md px-6 py-12 text-center text-sm text-black/50">
            Per-supplier discounts (rates, in-house vs supplier funding, promo tag)
            are added here once the customer is saved.
          </div>
        </template>
        <template #cheques>
          <CustomerPdcLedger v-if="!isNew" :customer-id="route.params.id?.toString?.() || ''" />
        </template>
        <template #history>
          <SharedPostedHistory
            v-if="!isNew"
            endpoint="customers"
            :record-id="route.params.id?.toString?.() || ''" />
        </template>
      </UITabs>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk } from "@phosphor-icons/vue";

const route = useRoute();

const isNew = computed(() => route.params.id === "new");

const activeTab = ref("basic");
// Supplier Discounts stays visible on a new customer (see its slot); the
// record-backed tabs appear after the first save.
const tabs = computed(() => [
  { value: "basic", label: "Basic Info" },
  ...(isNew.value ? [] : [{ value: "ledger", label: "Ledger" }]),
  { value: "supplier-discounts", label: "Supplier Discounts" },
  ...(isNew.value
    ? []
    : [
        { value: "cheques", label: "Cheques / PDC" },
        { value: "history", label: "History" },
      ]),
]);

const {
  data: customer,
  suspense,
  isLoading: isLoadingCustomer,
} = useCustomerQuery(route.params.id as string);
if (!isNew.value) await suspense();

const form = ref<Record<string, any>>({
  code: "",
  name: "",
  address_1: "",
  address_2: "",
  area_code: "",
  zip_code: "",
  contact: "",
  email: "",
  phone_1: "",
  phone_2: "",
  phone_3: "",
  tin: "",
  account_number: "",
  remarks: "",
  salesman_id: null,
  customer_group_id: null,
  customer_type_id: null,
  area_name: "",
  route_id: null,
  price_matrix: null,
  price_scheme: null,
  discount_1: null,
  discount_2: null,
  discount_3: null,
  terms: null,
  terms_description: "",
  pay_type: "",
  credit_limit: null,
  credit_balance: 0,
  credit_memo: 0,
  deposit: 0,
  status: "ACTIVE",
  senior: false,
  points_enabled: false,
  credit_enabled: false,
  wholesale: false,
  discount_enabled: false,
  invoicing: null,
  sc: null,
  print_type: null,
  picture_path: "",
  penalty: null,
  penalty_addon: null,
  credit_range_1_from: null,
  credit_range_1_to: null,
  credit_range_2_from: null,
  credit_range_2_to: null,
  pay_count: null,
  payment_schedule_1: null,
  payment_schedule_2: null,
});

watch(
  customer,
  (data) => {
    if (!data) return;
    Object.assign(form.value, data);
    coerceNumbers(form.value, [
      "price_matrix",
      "terms",
      "discount_1",
      "discount_2",
      "discount_3",
      "credit_limit",
      "credit_balance",
      "credit_memo",
      "deposit",
      "sc",
      "penalty",
      "penalty_addon",
      "pay_count",
      "credit_range_1_from",
      "credit_range_1_to",
      "credit_range_2_from",
      "credit_range_2_to",
      "payment_schedule_1",
      "payment_schedule_2",
    ]);
  },
  { immediate: true },
);

const salesmanSearch = ref("");
const {
  options: salesmanOptions,
  isSearching: isSearchingSalesmen,
  selectedLabel: selectedSalesmanLabel,
  onSelect: onSalesmanSelect,
} = useServerSearch("salesmen", salesmanSearch, {
  labelFn: (s: any) => `${s.code} — ${s.name}`,
  valueFn: (s: any) => s.id,
  initialValue: computed(() => form.value.salesman_id),
});
const { records: groups } = useLookup("customer-groups");
const { records: types } = useLookup("customer-types");
const { records: areas } = useLookup("areas");
const { records: routes } = useLookup("routes");

const groupOptions = computed(() =>
  groups.value.map((g: any) => ({ value: g.id, label: g.name || g.code })),
);
const typeOptions = computed(() =>
  types.value.map((t: any) => ({ value: t.id, label: t.name || t.code })),
);
const areaOptions = computed(() =>
  areas.value.map((a: any) => ({
    value: a.code,
    label: `${a.code} — ${a.name || ""}`.trim(),
  })),
);
const routeOptions = computed(() =>
  routes.value.map((r: any) => ({ value: r.id, label: r.name || r.code })),
);
const { create, update, isCreating, isUpdating } = useCustomerMutations();
const isSaving = computed(() => isCreating.value || isUpdating.value);

async function save() {
  try {
    if (isNew.value) {
      const created = await create(form.value);
      navigateTo(`/customers/${created.id}`);
    } else {
      await update({ id: route.params.id as string, payload: form.value });
    }
  } catch (err: any) {
    console.error("Save failed:", err);
  }
}
</script>
