<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="AR Ledger" :rawEntityData="arl" :entityNumber="arl?.id">
        <template #back-button>
          <UIBackButton to="/account-receivables/ledgers" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :doc-status="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <UIButton v-if="docStatus === 'OPEN' && !isNew && !isEditing" @click="postArl"> Post </UIButton>
          <!-- The AR COLLECTION LIST handed to the collector. -->
          <UIButton v-if="docStatus && docStatus !== 'CANCELLED' && !isNew && !isEditing" variant="secondary" @click="printArl">
            Print
          </UIButton>
          <UIButton v-if="docStatus === 'OPEN' && !isNew && !isEditing" @click="showCancelModal = true" variant="destructive">
            Cancel ARL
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
        <!-- Create mode: collector info + SI selection -->
        <UIFormSection title="Ledger Info" :default-open="true" :cols="3">
          <UISearchableSelect
            label="Collector"
            v-model="form.collector_code"
            :options="userOptions"
            placeholder="Select collector..."
            :readonly="!isEditing" />
          <UISelect
            label="Route"
            v-model="form.route_id"
            :options="routeOptions"
            placeholder="Select route..."
            :readonly="!isEditing" />
          <UIReadOnlyField label="Total SI" :value="form.total_si" format="number" />
          <UIReadOnlyField label="Total Collection" :value="form.total_collection" format="number" />
          <UIReadOnlyField label="Balance" :value="(Number(form.total_si) || 0) - (Number(form.total_collection) || 0)" format="number" />
        </UIFormSection>

        <!-- Create mode: AR-code-filtered invoice picker -->
        <div v-if="isNew" class="flex items-end gap-3">
          <UISelect
            label="AR Code"
            v-model="arCodeFilter"
            :options="arCodeOptions"
            placeholder="All AR codes"
            container-class="w-56" />
          <UIInput
            label="Search (SI #, customer)"
            v-model="siSearch"
            placeholder="Filter eligible invoices..."
            container-class="flex-1"
            class="text-xs"
            @keydown.enter="loadSIs" />
          <UIButton @click="loadSIs" size="sm" class="shrink-0" :loading="loadingSIs">
            Find Invoices
          </UIButton>
        </div>

        <!-- SI Lines Table -->
        <div>
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-medium">Sales Invoice Lines</h3>
          </div>

          <div class="rounded-xl border border-black/10 overflow-hidden">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left w-10">#</th>
                  <th class="th-sm text-left">SI #</th>
                  <th class="th-sm text-left">SI Date</th>
                  <th class="th-sm text-left">Customer</th>
                  <th class="th-sm text-left">Company</th>
                  <th class="th-sm text-left">Salesman</th>
                  <th class="th-sm text-right">SI Amount</th>
                  <th class="th-sm text-right">Returns</th>
                  <th class="th-sm text-right">Paid</th>
                  <th class="th-sm text-right">Balance</th>
                  <th class="th-sm text-center">Pay Status</th>
                  <th class="th-sm text-center">Pay Type</th>
                  <th v-if="form.status === 'OPEN' && !isNew" class="px-3 py-2 w-20"></th>
                  <th v-if="isNew" class="px-3 py-2 w-16"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(line, index) in lineItems" :key="index" class="border-t border-black/5">
                  <td class="px-3 py-2 text-black/40">{{ index + 1 }}</td>
                  <td class="px-3 py-2 font-mono">{{ line.si_number }}</td>
                  <td class="px-3 py-2">{{ formatDate(line.si_date) }}</td>
                  <td class="px-3 py-2">{{ line.customer_code }}</td>
                  <td class="px-3 py-2">{{ line.company }}</td>
                  <td class="px-3 py-2">{{ line.salesman?.name }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.si_amount) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.return_amount) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.pay_amount) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums" :class="Number(line.balance) > 0 ? 'text-red-600' : ''">{{ formatCurrency(line.balance) }}</td>
                  <td class="px-3 py-2 text-center">
                    <span class="text-xs" :class="line.pay_status_name === 'PAID' ? 'text-green-600' : 'text-amber-600'">{{ line.pay_status_name }}</span>
                  </td>
                  <td class="px-3 py-2 text-center text-xs">{{ line.payment_method || '—' }}</td>
                  <td v-if="form.status === 'OPEN' && !isNew" class="px-3 py-2 text-center">
                    <UIButton v-if="line.pay_status_name !== 'PAID'" @click="openPayModal(line)" size="xs">
                      Mark as paid
                    </UIButton>
                  </td>
                  <td v-if="isNew" class="px-3 py-2 text-center">
                    <UIButton @click="removeLine(index)" size="xs" variant="ghost">Remove</UIButton>
                  </td>
                </tr>
                <tr v-if="lineItems.length === 0">
                  <td :colspan="isNew || (form.status === 'OPEN' && !isNew) ? 13 : 12" class="px-3 py-6 text-center text-black/40">
                    {{ isNew ? 'Pick an AR Code or search, then click "Find Invoices".' : 'No invoice lines.' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </UIScrollArea>

    <!-- Cancel Modal -->
    <UIModal
      v-model:open="showCancelModal"
      title="Cancel AR Ledger"
      description="This action cannot be undone."
      confirm-label="Cancel ARL"
      @confirm="cancelArl">
      <UIInput v-model="cancelReason" label="Reason" placeholder="Enter reason..." class="text-sm" />
    </UIModal>

    <!-- Payment Modal -->
    <UIModal
      v-model:open="showPayModal"
      title="Record Payment"
      :description="`SI #${payLine?.si_number} — Balance: ${formatCurrency(payLine?.balance)}`"
      confirm-label="Record Payment"
      @confirm="submitPayment">
      <div class="space-y-3">
        <UISelect v-model="payForm.payment_method" label="Payment Type" :options="payTypeOptions" class="text-sm" />
        <UINumberInput v-model="payForm.amount" label="Amount" class="text-sm">
          <template #prepend>₱</template>
        </UINumberInput>
        <UIInput v-model="payForm.pay_ref_no" label="Reference No." class="text-sm" />
        <UIDatePicker v-model="payForm.pay_ref_date" label="Reference Date" />
      </div>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhPencilSimple } from "@phosphor-icons/vue";
import { toast } from 'vue-sonner'
import type { ArLedgerCreatePayload, ArLedgerUpdatePayload, ArLedgerPaymentPayload } from '~/composables/api/types/ar-ledger'

const route = useRoute()

const isNew = computed(() => route.params.id === 'new')

const { data: arl, suspense } = useArLedgerQuery(route.params.id as string)
if (!isNew.value) await suspense()

const docStatus = computed(() => arl.value?.status ?? null)
const statusEditable = computed(() => isNew.value || docStatus.value === 'OPEN')

const { records: users } = useLookup('users')
const userOptions = computed(() =>
  users.value.map((u: any) => ({ value: u.code, label: `${u.code} — ${u.name}` }))
)
const { records: routeRecords } = useLookup('routes')
const routeOptions = computed(() =>
  routeRecords.value.map((r: any) => ({ value: r.id, label: r.name || r.code }))
)

const form = ref<Record<string, any>>({
  collector_code: '',
  collector_name: '',
  route_id: null,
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
function onCancelEdit() { if (isNew.value) { navigateTo('/account-receivables/ledgers'); return } cancelEdit() }

watch(arl, (data) => {
  if (!data) return
  const { items, id, status, ...fields } = data
  Object.assign(form.value, fields)
  lineItems.value = items || []
}, { immediate: true })

// Create-mode invoice picker — fetch eligible invoices (POSTED, UNPAID, on
// credit terms, not already in an active ledger) filtered by AR code. Lines are
// keyed by the canonical id (the printed si_number repeats / is 0).
const { $api } = useNuxtApp()
const { records: arCodes } = useLookup('ar-codes', undefined, { perPage: 300 })
const arCodeOptions = computed(() =>
  arCodes.value.map((c: any) => ({ value: c.code, label: c.code }))
)
const arCodeFilter = ref<string | null>(null)
const siSearch = ref('')
const loadingSIs = ref(false)

async function loadSIs() {
  loadingSIs.value = true
  try {
    const qs = new URLSearchParams()
    if (arCodeFilter.value) qs.set('ar_code', arCodeFilter.value)
    if (siSearch.value) qs.set('search', siSearch.value)
    qs.set('per_page', '200')
    const res: any = await $api(`/ar-ledgers/selectable-invoices?${qs.toString()}`)
    const existing = new Set(lineItems.value.map(l => Number(l.id ?? l.si_number)))
    const fresh = (res.data ?? []).filter((inv: any) => !existing.has(Number(inv.id)))
    lineItems.value.push(...fresh.map((inv: any) => ({
      id: inv.id,
      si_number: inv.id,
      si_date: inv.si_date,
      customer_code: inv.customer?.code ?? inv.company,
      company: inv.company,
      salesman: inv.salesman,
      si_amount: inv.si_amount,
      return_amount: inv.return_amount ?? 0,
      pay_amount: 0,
      balance: inv.balance ?? ((Number(inv.si_amount) || 0) - (Number(inv.return_amount) || 0)),
      pay_status_name: 'UNPAID',
      payment_method: '',
      ar_code: inv.ar_code,
    })))
    if (fresh.length === 0) toast.info('No new eligible invoices for that filter.')
  } finally {
    loadingSIs.value = false
  }
}

function removeLine(index: number) {
  lineItems.value.splice(index, 1)
}

const { create, update, post, cancel, payLine: payLineMutation } = useArLedgerMutations()

async function save() {
  if (isNew.value) {
    const siNos = lineItems.value.map(l => Number(l.id ?? l.si_number)).filter(Boolean)
    if (siNos.length === 0) {
      toast.error('Please add at least one invoice.')
      return
    }
    const payload: ArLedgerCreatePayload = {
      collector_code: form.value.collector_code,
      collector_name: form.value.collector_name || null,
      route_id: form.value.route_id || null,
      si_nos: siNos,
    }
    const created = await create(payload)
    endEdit()
    navigateTo(`/account-receivables/ledgers/${created.id}`)
  } else {
    const payload: ArLedgerUpdatePayload = {
      collector_code: form.value.collector_code,
      collector_name: form.value.collector_name || null,
      route_id: form.value.route_id || null,
    }
    await update({ id: route.params.id as string, payload })
    endEdit()
  }
}

function printArl() {
  const backendUrl = useRuntimeConfig().public.backendUrl
  window.open(`${backendUrl}/print/ar-ledgers/${route.params.id}`, '_blank')
}

async function postArl() {
  try {
    await post(route.params.id as string)
  } catch (e: any) {
  }
}

const showCancelModal = ref(false)
const cancelReason = ref('')
async function cancelArl() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value })
  showCancelModal.value = false
}

// Payment recording
const showPayModal = ref(false)
const payLine = ref<Record<string, any> | null>(null)
const payForm = ref<ArLedgerPaymentPayload>({ payment_method: 'CASH', amount: 0, pay_ref_no: '', pay_ref_date: '' })
const payTypeOptions = [
  { value: 'CASH', label: 'Cash' },
  { value: 'CHECK', label: 'Check' },
  { value: 'CM', label: 'Credit Memo' },
  { value: 'CN', label: 'Credit Note' },
]

function openPayModal(line: Record<string, any>) {
  payLine.value = line
  payForm.value = { payment_method: 'CASH', amount: Number(line.balance) || 0, pay_ref_no: '', pay_ref_date: '' }
  showPayModal.value = true
}

async function submitPayment() {
  if (!payLine.value) return
  try {
    await payLineMutation({
      id: route.params.id as string,
      lineId: payLine.value.id,
      payload: payForm.value,
    })
    showPayModal.value = false
  } catch (e: any) {
  }
}

const { formatCurrency, formatDate } = useFormatters()
</script>
