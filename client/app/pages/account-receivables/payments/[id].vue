<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="AR Payment" :rawEntityData="arp" :entityNumber="arp?.id">
        <template #back-button>
          <UIBackButton to="/account-receivables/payments" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :doc-status="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <UIButton
            v-if="isUnposted && !isNew && !isEditing"
            variant="secondary"
            @click="showAssignModal = true">
            Assign Cheques
          </UIButton>
          <UIButton v-if="docStatus === 'OPEN' && !isNew && !isEditing" @click="verifyArp"> Verify </UIButton>
          <UIButton v-if="docStatus === 'VERIFIED' && !isEditing" variant="secondary" @click="unverifyArp">
            Unverify
          </UIButton>
          <UIButton v-if="docStatus === 'VERIFIED' && !isEditing" @click="postArp"> Post </UIButton>
          <UIButton v-if="isUnposted && !isNew && !isEditing" @click="showCancelModal = true" variant="destructive">
            Cancel ARP
          </UIButton>
          <UIButton v-if="isUnposted && !isNew && !isEditing" @click="deleteArp" variant="destructive">
            Delete
          </UIButton>
          <UIButton v-if="docStatus === 'POSTED' && !isEditing" variant="secondary" @click="printArp">
            <template #prepend><PhPrinter weight="bold" /></template>
            Print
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
        <p
          v-if="docStatus === 'OPEN' && !isNew"
          class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
          This collection has not been verified. Legacy required a second person to check the batch
          against the physical cash and cheques before it could post.
        </p>
        <p
          v-else-if="docStatus === 'VERIFIED'"
          class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
          Verified{{ arp?.verifier?.name ? ` by ${arp.verifier.name}` : "" }}. Editing the cheque
          assignment will void this.
        </p>

        <UIFormSection title="Payment Info" :default-open="true" :cols="3">
          <UIDatePicker
            label="Date"
            v-model="form.doc_date"
            :readonly="!isEditing" />
          <UIDatePicker
            label="Delivery Date"
            v-model="form.delivery_date"
            :readonly="!isEditing" />
          <UINumberInput
            label="AR Ledger #"
            v-model="form.ar_ledger_id"
            :readonly="!isEditing" />
          <UINumberInput
            label="Remittance Slip #"
            required
            v-model="form.remittance_id"
            :readonly="!isEditing" />
          <UISearchableSelect
            label="Collector"
            v-model="form.collector_code"
            :options="userOptions"
            placeholder="Select collector..."
            :readonly="!isEditing" />
          <UISearchableSelect
            label="Account Officer"
            v-model="form.ao_code"
            :options="userOptions"
            placeholder="Select account officer..."
            :readonly="!isEditing" />
        </UIFormSection>

        <!-- Load ARL lines button (create mode) -->
        <div v-if="isNew && form.ar_ledger_id" class="flex gap-2">
          <UIButton @click="loadArlLines" size="xs">Load ARL Lines</UIButton>
        </div>

        <!-- Payment Lines Table -->
        <div>
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-medium">Payment Lines</h3>
          </div>

          <div class="rounded-xl border border-black/10 overflow-hidden">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left w-10">#</th>
                  <th class="th-sm text-left">SI #</th>
                  <th class="th-sm text-left">Customer</th>
                  <th class="th-sm text-left">Company</th>
                  <th class="th-sm text-center w-14">AR Type</th>
                  <th class="th-sm text-right">Gross</th>
                  <th class="th-sm text-right">Cash (₱)</th>
                  <th class="th-sm text-right">Check (₱)</th>
                  <th class="th-sm text-right">CM (₱)</th>
                  <th class="th-sm text-right">CN (₱)</th>
                  <th class="th-sm text-left">Check #</th>
                  <th class="th-sm text-right">Partial</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(line, index) in lineItems" :key="index" class="border-t border-black/5">
                  <td class="px-3 py-2 text-black/40">{{ index + 1 }}</td>
                  <td class="px-3 py-2 font-mono">{{ line.si_no }}</td>
                  <td class="px-3 py-2">{{ line.customer_code }}</td>
                  <td class="px-3 py-2">{{ line.company }}</td>
                  <td class="px-3 py-2 text-center text-xs">{{ line.ar_type === '1' ? 'AR' : '—' }}</td>
                  <td class="px-3 py-2 text-right">
                    <span class="tabular-nums">{{ formatCurrency(line.gross_amount) }}</span>
                  </td>
                  <td class="px-3 py-2 text-right">
                    <UINumberInput v-if="isEditing" sr-only label="Cash" v-model="line.cash_amount" class="text-xs text-right w-24" />
                    <span v-else class="tabular-nums">{{ formatCurrency(line.cash_amount) }}</span>
                  </td>
                  <td class="px-3 py-2 text-right">
                    <UINumberInput v-if="isEditing" sr-only label="Check" v-model="line.check_amount" class="text-xs text-right w-24" />
                    <span v-else class="tabular-nums">{{ formatCurrency(line.check_amount) }}</span>
                  </td>
                  <td class="px-3 py-2 text-right">
                    <UINumberInput v-if="isEditing" sr-only label="CM" v-model="line.cm_amount" class="text-xs text-right w-20" />
                    <span v-else class="tabular-nums">{{ formatCurrency(line.cm_amount) }}</span>
                  </td>
                  <td class="px-3 py-2 text-right">
                    <UINumberInput v-if="isEditing" sr-only label="CN" v-model="line.cn_amount" class="text-xs text-right w-20" />
                    <span v-else class="tabular-nums">{{ formatCurrency(line.cn_amount) }}</span>
                  </td>
                  <td class="px-3 py-2">
                    <UIInput v-if="isEditing && Number(line.check_amount) > 0" sr-only label="Check #" v-model="line.check_no" class="text-xs w-24" />
                    <span v-else class="text-xs">{{ line.check_no || '—' }}</span>
                  </td>
                  <td class="px-3 py-2 text-right tabular-nums" :class="computePartial(line) > 0 ? 'text-red-600' : ''">
                    {{ formatCurrency(computePartial(line)) }}
                  </td>
                </tr>
                <tr v-if="lineItems.length === 0">
                  <td colspan="12" class="px-3 py-6 text-center text-black/40">
                    {{ isNew ? 'Enter an AR Ledger # and click "Load ARL Lines".' : 'No payment lines.' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Reconciliation Summary -->
        <UIFormSection title="Reconciliation Summary" :default-open="true" :cols="3">
          <UIReadOnlyField label="ARL Total" :value="summary.amountArl" format="number" />
          <UIReadOnlyField label="RS Total" :value="form.amount_rs || summary.amountRs" format="number" />
          <UIReadOnlyField label="Total Paid" :value="summary.amountPaid" format="number" />
          <UIReadOnlyField label="AR Remaining" :value="summary.amountAr" format="number" />
          <UIReadOnlyField label="Cash Offset" :value="summary.offsetCash" format="number" />
          <UIReadOnlyField label="Check Offset" :value="summary.offsetCheck" format="number" />
          <UIReadOnlyField label="Total Offset" :value="summary.offsetTotal" format="number" />
          <UIReadOnlyField label="SIs Paid" :value="`${summary.countPaid} / ${lineItems.length}`" />
          <UIReadOnlyField label="Checks" :value="summary.countChecks" />
        </UIFormSection>
      </div>
    </UIScrollArea>

    <!-- Cancel Modal -->
    <UIModal
      v-model:open="showCancelModal"
      title="Cancel AR Payment"
      description="This action cannot be undone."
      confirm-label="Cancel ARP"
      @confirm="cancelArp">
      <UIInput v-model="cancelReason" label="Reason" placeholder="Enter reason..." class="text-sm" />
    </UIModal>

    <ArPaymentChequeAssignmentModal
      v-if="!isNew"
      v-model:open="showAssignModal"
      :payment-id="route.params.id as string"
      :lines="arp?.items ?? []" />
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhPencilSimple, PhPrinter } from "@phosphor-icons/vue";
import { toast } from 'vue-sonner'
import type { ArPaymentCreatePayload } from '~/composables/api/types/ar-payment'

const route = useRoute()
const { $api } = useNuxtApp()

const isNew = computed(() => route.params.id === 'new')

const { data: arp, suspense } = useArPaymentQuery(route.params.id as string)
if (!isNew.value) await suspense()

const docStatus = computed(() => arp.value?.status ?? null)
// OPEN and VERIFIED are both unposted: a verified collection can still be
// corrected, and correcting it voids the verification.
const isUnposted = computed(() => docStatus.value === 'OPEN' || docStatus.value === 'VERIFIED')
const statusEditable = computed(() => isNew.value || isUnposted.value)

const { records: users } = useLookup('users')
const userOptions = computed(() =>
  users.value.map((u: any) => ({ value: u.code, label: `${u.code} — ${u.name}` }))
)

const form = ref<Record<string, any>>({
  doc_date: new Date().toISOString().slice(0, 10),
  delivery_date: '',
  ar_ledger_id: null,
  remittance_id: null,
  collector_code: '',
  ao_code: '',
  amount_rs: 0,
})

const lineItems = ref<Array<Record<string, any>>>([])

// Detail pages open in readonly view; Edit enters edit mode, Cancel reverts.
const isEditing = ref(isNew.value)
let editSnapshot: { form: any; lines: any[] } | null = null
function beginEdit() {
  editSnapshot = { form: JSON.parse(JSON.stringify(form.value)), lines: JSON.parse(JSON.stringify(lineItems.value)) }
  isEditing.value = true
}
function cancelEdit() {
  if (editSnapshot) { form.value = editSnapshot.form; lineItems.value = editSnapshot.lines; editSnapshot = null }
  isEditing.value = false
}
function endEdit() { editSnapshot = null; isEditing.value = false }
function onCancelEdit() { if (isNew.value) { navigateTo('/account-receivables/payments'); return } cancelEdit() }

watch(arp, (data) => {
  if (!data) return
  const { items, id, status, ...fields } = data
  Object.assign(form.value, fields)
  coerceNumbers(form.value, ['amount_rs'])
  lineItems.value = (items || []).map((item: any) => {
    const line = {
      si_no: item.si_no ?? String(item.si_number ?? ''),
      customer_code: item.customer_code,
      company: item.company,
      ar_type: item.ar_type,
      gross_amount: item.gross_amount,
      cash_amount: item.cash_amount,
      check_amount: item.check_amount,
      cm_amount: item.cm_amount,
      cn_amount: item.cn_amount,
      check_no: item.check_no,
    }
    coerceNumbers(line, ['gross_amount', 'cash_amount', 'check_amount', 'cm_amount', 'cn_amount'])
    return line
  })
}, { immediate: true })

function computePartial(line: Record<string, any>) {
  const gross = Number(line.gross_amount) || 0
  const paid = (Number(line.cash_amount) || 0) + (Number(line.check_amount) || 0) + (Number(line.cm_amount) || 0) + (Number(line.cn_amount) || 0)
  return Math.max(0, gross - paid)
}

const summary = computed(() => {
  let amountArl = 0, payCash = 0, payCheck = 0, payCm = 0, payCn = 0, countPaid = 0, countChecks = 0
  for (const line of lineItems.value) {
    const gross = Number(line.gross_amount) || 0
    const cash = Number(line.cash_amount) || 0
    const check = Number(line.check_amount) || 0
    const cm = Number(line.cm_amount) || 0
    const cn = Number(line.cn_amount) || 0
    amountArl += gross
    payCash += cash
    payCheck += check
    payCm += cm
    payCn += cn
    if (gross - cash - check - cm - cn <= 0) countPaid++
    if (check > 0) countChecks++
  }
  const amountPaid = payCash + payCheck + payCm + payCn
  const amountRs = Number(form.value.amount_rs) || 0
  return {
    amountArl: Math.round(amountArl * 100) / 100,
    amountRs,
    amountPaid: Math.round(amountPaid * 100) / 100,
    amountAr: Math.round((amountArl - amountPaid) * 100) / 100,
    offsetCash: Math.round((amountRs - payCash) * 100) / 100,
    offsetCheck: Math.round((0 - payCheck) * 100) / 100,
    offsetTotal: Math.round((amountRs - amountPaid) * 100) / 100,
    countPaid,
    countChecks,
  }
})

// Load ARL lines for create mode
async function loadArlLines() {
  if (!form.value.ar_ledger_id) return
  try {
    const arl = await $api<any>(`/ar-ledgers/${form.value.ar_ledger_id}`)
    form.value.collector_code = arl.collector_code || ''
    lineItems.value = (arl.items || []).map((item: any) => ({
      si_no: String(item.si_number),
      customer_code: item.customer_code || '',
      company: item.company || '',
      ar_type: '',
      gross_amount: (Number(item.balance) || 0) + (Number(item.pay_amount) || 0),
      cash_amount: item.payment_method === 'CASH' ? Number(item.pay_amount) || 0 : 0,
      check_amount: item.payment_method === 'CHECK' ? Number(item.pay_amount) || 0 : 0,
      cm_amount: item.payment_method === 'CM' ? Number(item.pay_amount) || 0 : 0,
      cn_amount: item.payment_method === 'CN' ? Number(item.pay_amount) || 0 : 0,
      check_no: item.payment_method === 'CHECK' ? item.pay_ref_no || '' : '',
    }))
  } catch (e: any) {
  }
}

const { create, post, cancel, remove, verify, unverify } = useArPaymentMutations()
const confirm = useConfirm()

const showAssignModal = ref(false)

// Verify Payment (legacy ARP001 / VERIFYMULTI). Confirmed rather than
// one-click: it is the step that lets money leave the collector's hands.
async function verifyArp() {
  await confirm({
    title: 'Verify AR Payment',
    description: 'Confirm the cash and cheques on this collection match the physical batch?',
    confirmLabel: 'Verify',
    action: () => verify(route.params.id as string),
    feedbackToast: 'Verifying...',
  })
}

async function unverifyArp() {
  await confirm({
    title: 'Unverify AR Payment',
    description: 'Return this collection to OPEN so it can be corrected?',
    confirmLabel: 'Unverify',
    action: () => unverify({ id: route.params.id as string }),
    feedbackToast: 'Unverifying...',
  })
}

async function deleteArp() {
  const ok = await confirm({
    title: 'Delete AR Payment',
    description: 'Delete this AR payment? This cannot be undone.',
    confirmLabel: 'Delete',
    action: () => remove(route.params.id as string),
    feedbackToast: 'Deleting AR payment...',
  })
  if (ok) navigateTo('/account-receivables/payments')
}

async function save() {
  const payload: ArPaymentCreatePayload = {
    doc_date: form.value.doc_date,
    delivery_date: form.value.delivery_date || null,
    ar_ledger_id: form.value.ar_ledger_id,
    remittance_id: form.value.remittance_id || null,
    collector_code: form.value.collector_code,
    ao_code: form.value.ao_code || null,
    lines: lineItems.value.map(l => ({
      si_no: l.si_no,
      customer_code: l.customer_code,
      company: l.company || null,
      ar_type: l.ar_type || null,
      gross_amount: Number(l.gross_amount) || 0,
      cash_amount: Number(l.cash_amount) || 0,
      check_amount: Number(l.check_amount) || 0,
      cm_amount: Number(l.cm_amount) || 0,
      cn_amount: Number(l.cn_amount) || 0,
      check_no: l.check_no || null,
    })),
  }
  try {
    if (isNew.value) {
      const created = await create(payload)
      endEdit()
      navigateTo(`/account-receivables/payments/${created.id}`)
    } else {
      toast.error('AR Payments cannot be edited after creation. Cancel and recreate if needed.')
    }
  } catch (e: any) {
  }
}

async function postArp() {
  try {
    await post(route.params.id as string)
  } catch (e: any) {
  }
}

function printArp() {
  const backendUrl = useRuntimeConfig().public.backendUrl
  window.open(`${backendUrl}/print/ar-payments/${route.params.id}`, "_blank")
}

const showCancelModal = ref(false)
const cancelReason = ref('')
async function cancelArp() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value })
  showCancelModal.value = false
}

const { formatCurrency } = useFormatters()
</script>
