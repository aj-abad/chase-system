<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea>
      <SharedDetailsPageTopBar entityName="Supplier" :rawEntityData="supplier">
        <template #back-button>
          <UIBackButton to="/suppliers" />
        </template>
        <template #extra-details>
          <span class="text-sm text-black/60 mr-2">{{ form.name }}</span>
        </template>
        <template #actions>
          <UIButton :disabled="isSaving" @click="save">
            <template #prepend><PhFloppyDisk weight="bold" /></template>
            {{ isSaving ? 'Saving...' : 'Save' }}
          </UIButton>
        </template>
      </SharedDetailsPageTopBar>

      <UITabs v-model="activeTab" :tabs="tabs" list-class="sticky top-18.5">
        <template #basic>
          <div class="space-y-2 px-6 pb-4">
        <UIFormSection title="Identity" :cols="3">
          <!-- The code is server-issued (V206, V207, …) — see CodeGeneratorService. -->
          <UIReadOnlyField
            label="Supplier Code"
            :value="isNew ? 'Assigned on save' : form.code" />
          <UIInput v-model="form.name" label="Name" maxlength="100" class="sm:col-span-2" />
          <UIInput v-model="form.contact_person" label="Contact Person" maxlength="60" />
          <UIInput v-model="form.contact_position" label="Position" maxlength="30" />
          <UIInput v-model="form.email" label="Email" maxlength="100" />
          <UIInput v-model="form.phone_1" label="Phone 1" maxlength="30" />
          <UIInput v-model="form.phone_2" label="Phone 2" maxlength="30" />
          <UIInput v-model="form.phone_3" label="Phone 3" maxlength="30" />
          <UIInput v-model="form.remarks" label="Remarks" maxlength="60" class="sm:col-span-3" />
        </UIFormSection>

        <UIFormSection title="Address" :cols="3">
          <UIInput v-model="form.address_street" label="Street Address" maxlength="100" class="sm:col-span-2" />
          <UIInput v-model="form.zip_code" label="ZIP Code" maxlength="10" />
          <UIInput v-model="form.address_other" label="Other Address" maxlength="100" class="sm:col-span-2" />
        </UIFormSection>

        <UIFormSection title="Terms & Pricing" :cols="4">
          <UINumberInput v-model="form.terms" label="Terms (days)" step="1" :min="0" />
          <UINumberInput v-model="form.min_order" label="Min Order" step="0.01" :min="0" />
          <UINumberInput v-model="form.multiplier" label="Multiplier" step="0.01" />
          <UINumberInput v-model="form.visit_frequency" label="Visit Freq (days)" step="0.01" />
          <UINumberInput v-model="form.delivery_days" label="Delivery Days" step="0.01" />
          <UINumberInput v-model="form.discount_4" label="Discount Lvl 4" step="0.01" />
          <UINumberInput v-model="form.discount_5" label="Discount Lvl 5" step="0.01" />
          <UINumberInput v-model="form.discount_6" label="Discount Lvl 6" step="0.01" />
          <UINumberInput v-model="form.discount_7" label="Discount Lvl 7" step="0.01" />
        </UIFormSection>

        <UIFormSection title="Credit & Status" :cols="4">
          <UISelect
            v-model="form.status"
            label="Status"
            :options="[{ value: 'ACTIVE', label: 'Active' }, { value: 'INACTIVE', label: 'Inactive' }]"
            placeholder="Select..." />
          <UINumberInput v-model="form.credit_limit" label="Credit Limit" step="0.01" :min="0">
            <template #prepend>₱</template>
          </UINumberInput>
          <UIReadOnlyField label="Credit Balance" :value="form.credit_balance" format="number" />
          <UIReadOnlyField label="Debit Memo" :value="form.debit_memo" format="number" />
        </UIFormSection>
          </div>
        </template>
        <template #ledger>
          <SupplierLedger v-if="!isNew" :supplier-id="route.params.id?.toString?.() || ''" />
        </template>
        <template #history>
          <SharedPostedHistory
            v-if="!isNew"
            endpoint="suppliers"
            :record-id="route.params.id?.toString?.() || ''" />
        </template>
      </UITabs>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk } from "@phosphor-icons/vue";

const route = useRoute()

const isNew = computed(() => route.params.id === 'new')

const activeTab = ref("basic")
const tabs = computed(() => [
  { value: "basic", label: "Basic Info" },
  ...(isNew.value
    ? []
    : [
        { value: "ledger", label: "Ledger" },
        { value: "history", label: "History" },
      ]),
])

const { data: supplier, suspense } = useSupplierQuery(route.params.id as string)
if (!isNew.value) await suspense()

const form = ref<Record<string, any>>({
  code: '', name: '',
  address_street: '', address_other: '', zip_code: '',
  email: '', contact_person: '', contact_position: '',
  remarks: '', phone_1: '', phone_2: '', phone_3: '',
  terms: null, discount_4: null, discount_5: null, discount_6: null, discount_7: null,
  min_order: null, multiplier: null, visit_frequency: null, delivery_days: null,
  status: 'ACTIVE', credit_limit: null, credit_balance: 0, debit_memo: 0,
})

watch(supplier, (data) => {
  if (!data) return
  Object.assign(form.value, data)
  coerceNumbers(form.value, [
    'terms', 'discount_4', 'discount_5', 'discount_6', 'discount_7',
    'min_order', 'multiplier', 'visit_frequency', 'delivery_days',
    'credit_limit', 'credit_balance', 'debit_memo',
  ])
}, { immediate: true })

const { create, update, isCreating, isUpdating } = useSupplierMutations()
const isSaving = computed(() => isCreating.value || isUpdating.value)

async function save() {
  try {
    if (isNew.value) {
      const created = await create(form.value)
      navigateTo(`/suppliers/${created.id}`)
    } else {
      await update({ id: route.params.id as string, payload: form.value })
    }
  } catch (err: any) {
    console.error('Save failed:', err)
  }
}
</script>
