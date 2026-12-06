<template>
  <UIModal
    v-model:open="open"
    title="Open Remittance Slips"
    description="Cheques this customer still has on posted, unbanked slips. Pick the one being taken back.">
    <div class="space-y-3">
      <UIInput v-model="search" label="Cheque No." placeholder="Filter by cheque number..." class="text-sm" />

      <div class="max-h-72 overflow-y-auto rounded-lg border border-black/10">
        <table class="w-full text-xs">
          <thead class="bg-zinc-50 sticky top-0">
            <tr>
              <th class="th-sm text-left">Cheque No.</th>
              <th class="th-sm text-left">Date</th>
              <th class="th-sm text-left">Bank</th>
              <th class="th-sm text-left">RS #</th>
              <th class="th-sm text-right">Amount</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="isPending">
              <td colspan="5" class="px-3 py-6 text-center text-black/40">Loading...</td>
            </tr>
            <tr
              v-for="row in rows"
              v-else
              :key="row.line_id"
              class="border-t border-black/5 cursor-pointer hover:bg-zinc-50"
              @click="pick(row)">
              <td class="px-3 py-2 font-mono">{{ row.check_no }}</td>
              <td class="px-3 py-2">{{ formatDate(row.check_date) }}</td>
              <td class="px-3 py-2">{{ row.bank }}</td>
              <td class="px-3 py-2 font-mono">{{ row.remittance_id }}</td>
              <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(row.amount) }}</td>
            </tr>
            <tr v-if="!isPending && rows.length === 0">
              <td colspan="5" class="px-3 py-6 text-center text-black/40">
                {{
                  customerId
                    ? "No cheques on an unbanked slip for this customer."
                    : "Select a customer first."
                }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <template #footer>
      <UIButton variant="secondary" @click="open = false">Close</UIButton>
    </template>
  </UIModal>
</template>

<script setup lang="ts">
/**
 * Legacy's [Open RS] lookup (TPRX029). The cashier knows a cheque is coming
 * back but not which slip it went out on — this answers that, and picking a row
 * fills the withdrawal fields so nothing is retyped (and mistyped).
 */
export interface OpenRsLine {
  remittance_id: number;
  pr_date: string | null;
  salesman_name: string | null;
  line_id: number;
  check_no: string;
  check_date: string | null;
  bank: string | null;
  amount: number;
  customer_code: string | null;
  company: string | null;
}

const props = defineProps<{ customerId?: number | null }>();
const emit = defineEmits<{ select: [line: OpenRsLine] }>();

const open = defineModel<boolean>("open", { default: false });

const { formatCurrency, formatDate } = useFormatters();
const { $api } = useNuxtApp();

const search = ref("");
const debouncedSearch = refDebounced(search, 250);

const { data, isPending } = useQuery({
  queryKey: computed(() => [
    "cashier-switchings",
    "open-rs",
    props.customerId,
    debouncedSearch.value,
  ]),
  queryFn: () =>
    $api<{ data: OpenRsLine[] }>("/cashier-switchings/open-remittances", {
      params: {
        customer_id: props.customerId ?? undefined,
        search: debouncedSearch.value || undefined,
      },
    }).then((r) => r.data),
  // Only worth asking once the customer is known — without one the endpoint
  // would return every open cheque in the branch.
  enabled: computed(() => open.value && !!props.customerId),
});

const rows = computed(() => data.value ?? []);

function pick(row: OpenRsLine) {
  emit("select", row);
  open.value = false;
}
</script>
