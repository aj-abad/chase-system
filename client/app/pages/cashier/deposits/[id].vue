<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Deposit" :rawEntityData="deposit" :entityNumber="deposit?.id">
        <template #back-button>
          <UIBackButton to="/cashier/deposits" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :doc-status="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <UIButton v-if="docStatus === 'POSTED' && !isEditing" variant="secondary" @click="printSlip">
            Print Deposit Slip
          </UIButton>
          <UIButton v-if="docStatus === 'OPEN' && !isNew && !isEditing" @click="postDeposit"> Post </UIButton>
          <UIButton v-if="docStatus === 'POSTED' && !isEditing" variant="secondary" @click="showUnpostModal = true">
            Unpost
          </UIButton>
          <UIButton v-if="statusEditable && !isEditing" @click="beginEdit">
            <template #prepend><PhPencilSimple weight="bold" /></template>
            Edit
          </UIButton>
          <UIButton v-if="isEditing" @click="save">
            <template #prepend><PhFloppyDisk weight="bold" /></template>
            {{ isNew ? 'Create' : 'Save' }}
          </UIButton>
          <UIButton v-if="isEditing" variant="secondary" @click="onCancelEdit">Cancel</UIButton>
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <UIFormSection title="Deposit Info" :default-open="true" :cols="3">
          <UIDatePicker
            label="Deposit Date"
            v-model="form.deposit_date"
            :readonly="!isEditing" />
          <UIInput
            label="Deposit Account"
            v-model="form.deposit_account"
            :readonly="!isEditing" />
          <UISelect
            label="Deposit Type"
            :model-value="form.deposit_type"
            @update:model-value="onTypeChange"
            :options="[{ value: 'Cash', label: 'Cash' }, { value: 'Cheque', label: 'Cheque' }]"
            :readonly="!isEditing" />
          <UIInput
            label="Deposit Reference"
            v-model="form.deposit_reference"
            :readonly="!isEditing" />
          <UINumberInput
            label="Amount"
            v-model="form.amount"
            :readonly="!isEditing">
            <template #prepend>₱</template>
          </UINumberInput>
          <UIInput label="Remarks" v-model="form.remarks" :readonly="!isEditing" />
        </UIFormSection>

        <!-- The note count that goes to the teller. Cash deposits only: a cheque
             deposit is a list of instruments, not a bundle of notes. -->
        <CashierDepositDenominationTable
          v-if="form.deposit_type === 'Cash'"
          v-model="form"
          :amount="Number(form.amount) || 0"
          :readonly="!isEditing"
          @accept="(total) => (form.amount = total)" />

        <!-- On-hand selection (legacy GetOnHand). What can be banked depends on
             the deposit's type, so the browse switches with it. -->
        <div v-if="isEditing">
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-medium">
              {{ isCheque ? 'Select Cheques On Hand' : 'Select Remittance Slips' }}
            </h3>
            <span class="text-xs text-black/40">
              {{ selectedIds.length }} of {{ onHand?.totals.count ?? 0 }} selected —
              Total: {{ formatCurrency(selectedTotal) }}
            </span>
          </div>

          <div class="rounded-xl border border-black/10 overflow-hidden">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="px-3 py-2 w-10">
                    <UICheckbox
                      sr-only
                      label="All"
                      :model-value="allSelected"
                      @update:model-value="toggleAll" />
                  </th>
                  <template v-if="isCheque">
                    <th class="th-sm text-left">Cheque No.</th>
                    <th class="th-sm text-left">Received</th>
                    <th class="th-sm text-left">Bank</th>
                    <th class="th-sm text-left">Customer</th>
                    <th class="th-sm text-left">Class</th>
                    <th class="th-sm text-right">Amount</th>
                  </template>
                  <template v-else>
                    <th class="th-sm text-left">RS #</th>
                    <th class="th-sm text-left">Date</th>
                    <th class="th-sm text-left">Salesman</th>
                    <th class="th-sm text-right">Cash</th>
                    <th class="th-sm text-right">Cheque</th>
                    <th class="th-sm text-right">PR Amount</th>
                  </template>
                </tr>
              </thead>
              <tbody>
                <tr v-if="loadingOnHand">
                  <td colspan="7" class="px-3 py-6 text-center text-black/40">Loading...</td>
                </tr>
                <tr
                  v-for="row in onHandRows"
                  v-else
                  :key="row.id"
                  class="border-t border-black/5 cursor-pointer hover:bg-zinc-50"
                  :class="isSelected(row.id) ? 'bg-blue-50/50' : ''"
                  @click="toggle(row.id)">
                  <td class="px-3 py-2">
                    <UICheckbox
                      sr-only
                      label="Select"
                      :model-value="isSelected(row.id)"
                      @update:model-value="toggle(row.id)" />
                  </td>
                  <template v-if="isCheque">
                    <td class="px-3 py-2 font-mono">{{ row.cheque_no }}</td>
                    <td class="px-3 py-2">{{ formatDate(row.received_date) }}</td>
                    <td class="px-3 py-2">{{ row.bank }}</td>
                    <td class="px-3 py-2">{{ row.customer?.name }}</td>
                    <td class="px-3 py-2">{{ row.cheque_type }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.amount) }}</td>
                  </template>
                  <template v-else>
                    <td class="px-3 py-2 font-mono">{{ row.id }}</td>
                    <td class="px-3 py-2">{{ formatDate(row.pr_date) }}</td>
                    <td class="px-3 py-2">{{ row.salesman?.name ?? row.salesman_name }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.cash) }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.cheque) }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.pr_amount) }}</td>
                  </template>
                </tr>
                <tr v-if="!loadingOnHand && onHandRows.length === 0">
                  <td colspan="7" class="px-3 py-6 text-center text-black/40">
                    {{
                      isCheque
                        ? 'No posted, matured cheques left to bank.'
                        : 'No posted undeposited remittances available.'
                    }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- What this deposit actually holds, once saved. -->
        <div v-if="!isNew && linkedRemittances.length > 0">
          <h3 class="text-sm font-medium mb-3">Linked Remittance Slips</h3>
          <div class="rounded-xl border border-black/10 overflow-hidden">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left">RS #</th>
                  <th class="th-sm text-left">Date</th>
                  <th class="th-sm text-left">Salesman</th>
                  <th class="th-sm text-right">Cash</th>
                  <th class="th-sm text-right">Cheque</th>
                  <th class="th-sm text-right">PR Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="rs in linkedRemittances" :key="rs.id" class="border-t border-black/5">
                  <td class="px-3 py-2 font-mono">{{ rs.id }}</td>
                  <td class="px-3 py-2">{{ formatDate(rs.pr_date) }}</td>
                  <td class="px-3 py-2">{{ rs.salesman?.name ?? rs.salesman_name }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(rs.cash) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(rs.cheque) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(rs.pr_amount) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-if="!isNew && linkedCheques.length > 0">
          <h3 class="text-sm font-medium mb-3">Banked Cheques</h3>
          <div class="rounded-xl border border-black/10 overflow-hidden">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left">Cheque No.</th>
                  <th class="th-sm text-left">Bank</th>
                  <th class="th-sm text-left">Class</th>
                  <th class="th-sm text-left">Customer</th>
                  <th class="th-sm text-left">Status</th>
                  <th class="th-sm text-right">Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="c in linkedCheques" :key="c.id" class="border-t border-black/5">
                  <td class="px-3 py-2 font-mono">{{ c.cheque_no }}</td>
                  <td class="px-3 py-2">{{ c.bank }}</td>
                  <td class="px-3 py-2">{{ c.cheque_type }}</td>
                  <td class="px-3 py-2">{{ c.customer?.name }}</td>
                  <td class="px-3 py-2">{{ c.status }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(c.amount) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </UIScrollArea>

    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Deposit"
      description="Returns the deposit to OPEN. Any cheques on it come back on hand — unless the bank has already cleared or bounced one."
      confirm-label="Unpost"
      @confirm="unpostDeposit">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhPencilSimple } from "@phosphor-icons/vue";
import type { CashierDepositPayload } from '~/composables/api/types/cashier-deposit'

const route = useRoute()

const isNew = computed(() => route.params.id === 'new')

const { data: deposit, suspense } = useCashierDepositQuery(route.params.id as string)
if (!isNew.value) await suspense()

const docStatus = computed(() => deposit.value?.doc_status_name ?? null)
const statusEditable = computed(() => isNew.value || docStatus.value === 'OPEN')

const form = ref<Record<string, any>>({
  deposit_date: new Date().toISOString().slice(0, 10),
  deposit_account: '',
  deposit_type: 'Cash',
  deposit_reference: '',
  amount: 0,
  remarks: '',
  denom_1000: 0,
  denom_500: 0,
  denom_200: 0,
  denom_100: 0,
  denom_50: 0,
  denom_20: 0,
  denom_coins: 0,
})

// Detail pages open in readonly view; Edit enters edit mode, Cancel reverts.
const isEditing = ref(isNew.value)
let editSnapshot: Record<string, any> | null = null
function beginEdit() {
  editSnapshot = JSON.parse(JSON.stringify(form.value))
  isEditing.value = true
}
function cancelEdit() {
  if (editSnapshot) { form.value = editSnapshot; editSnapshot = null }
  isEditing.value = false
}
function endEdit() { editSnapshot = null; isEditing.value = false }
function onCancelEdit() { if (isNew.value) { navigateTo('/cashier/deposits'); return } cancelEdit() }

const linkedRemittances = computed(() => deposit.value?.remittances ?? [])
const linkedCheques = computed(() => deposit.value?.cheques ?? [])

watch(deposit, (data) => {
  if (!data) return
  const { remittances, cheques, id, doc_status_id, doc_status_name, ...fields } = data as Record<string, any>
  Object.assign(form.value, fields)
  coerceNumbers(form.value, ['amount', 'denom_coins'])
}, { immediate: true })

const isCheque = computed(() => form.value.deposit_type === 'Cheque')

const { data: onHand, isPending: loadingOnHand } = useDepositOnHandQuery(
  computed(() => form.value.deposit_type),
  isEditing,
)
const onHandRows = computed(() => onHand.value?.data ?? [])

const { selectedIds, selectedItems, toggle, toggleAll, isSelected, allSelected } =
  useSelectableList(onHandRows)

// A cash deposit foots on the slips' cash, not their full PR amount — the
// cheque half of a mixed slip goes to the bank on a different piece of paper.
const selectedTotal = computed(() =>
  selectedItems.value.reduce(
    (sum: number, row: any) => sum + (Number(isCheque.value ? row.amount : row.cash) || 0),
    0,
  ),
)

// Switching type changes what is selectable, so the selection cannot survive it.
function onTypeChange(value: any) {
  form.value.deposit_type = value
  selectedIds.value = []
}

const { create, update, post, unpost } = useCashierDepositMutations()

async function save() {
  // Both arrays go every time, the inactive one empty: switching a deposit
  // from Cheque to Cash has to release the cheques it was holding, or the
  // server refuses the save for carrying cheques it can no longer show.
  const payload: Record<string, any> = {
    ...form.value,
    remittance_ids: isCheque.value ? [] : selectedIds.value,
    cheque_ids: isCheque.value ? selectedIds.value : [],
  }

  if (isNew.value) {
    const created = await create(payload as CashierDepositPayload)
    endEdit()
    navigateTo(`/cashier/deposits/${created.id}`)
  } else {
    await update({ id: route.params.id as string, payload: payload as CashierDepositPayload })
    endEdit()
  }
}

async function postDeposit() {
  await post(route.params.id as string)
}

const showUnpostModal = ref(false)
const unpostReason = ref('')
async function unpostDeposit() {
  await unpost({ id: route.params.id as string, reason: unpostReason.value })
  showUnpostModal.value = false
  unpostReason.value = ''
}

// The slip that goes to the bank with the bundle. Posted only — the server
// refuses an unposted one, as legacy did ("Print not allowed!").
function printSlip() {
  const backendUrl = useRuntimeConfig().public.backendUrl
  window.open(`${backendUrl}/print/cashier-deposits/${route.params.id}`, '_blank')
}

const { formatCurrency, formatDate } = useFormatters()
</script>
