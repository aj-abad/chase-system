<template>
  <div class="space-y-2">
    <div class="rounded-lg border border-purple-200 bg-purple-50/60 px-4 py-3 text-sm text-purple-900">
      Scan-staged servicing order — assign the customer + supplier and set each
      line's price and service charge to complete it into a <b>LOADING</b> order.
      <span v-if="doc?.supplier_hint" class="block text-xs mt-1 text-purple-700">
        Supplier hint from scan: <b>{{ doc.supplier_hint }}</b>
      </span>
    </div>

    <UIFormSection title="Completion" :default-open="true" :cols="3">
      <UISearchableSelect
        label="Supplier (goods owner)"
        v-model="cForm.supplier_code"
        :options="supplierOptions"
        placeholder="Select supplier..."
        async
        v-model:search-term="supplierSearch"
        :is-searching="isSearchingSuppliers"
        :selected-label="selectedSupplierLabel"
        @select="onSupplierSelect" />
      <UISearchableSelect
        label="Customer (retail buyer)"
        v-model="cForm.customer_code"
        :options="customerOptions"
        placeholder="Select customer..."
        async
        v-model:search-term="customerSearch"
        :is-searching="isSearchingCustomers"
        :selected-label="selectedCustomerLabel"
        @select="onCustomerSelect" />
      <UIInput label="Price Level" v-model="cForm.price_level" type="number" />
      <div class="col-span-full">
        <UIInput label="Remarks" v-model="cForm.remarks" />
      </div>
    </UIFormSection>

    <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
      <div class="px-4 py-3 text-sm font-medium border-b border-black/10">
        Scanned Items — set price + service charge
      </div>
      <table class="w-full text-xs">
        <thead class="bg-zinc-50 border-b border-black/10">
          <tr>
            <th class="th-sm text-left w-8">#</th>
            <th class="th-sm text-left">Item</th>
            <th class="th-sm text-right w-[8ch]">Qty</th>
            <th class="th-sm text-left w-[6ch]">Unit</th>
            <th class="th-sm text-right w-[13ch]">Price (₱)</th>
            <th class="th-sm text-center w-[9ch]">Svc</th>
            <th class="th-sm text-right w-[8ch]">Svc %</th>
            <th class="th-sm text-right w-[16ch]">Svc Flat (₱)</th>
            <th class="th-sm text-right w-[12ch]">Svc Amt</th>
            <th class="th-sm text-right w-[13ch]">Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(l, i) in lines" :key="l.id" class="border-t border-black/5">
            <td class="px-3 py-2 text-black/40">{{ i + 1 }}</td>
            <td class="px-3 py-2">{{ l.item_description || `Item #${l.item_id}` }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ l.qty }}</td>
            <td class="px-3 py-2">{{ l.uom }}</td>
            <td class="px-3 py-2 text-right">
              <UINumberInput sr-only label="Price" :min="0" v-model="l.price" class="text-xs text-right w-24" @update:model-value="recalc(l)" />
            </td>
            <td class="px-3 py-2 text-center">
              <select v-model="l.svc_code" class="text-xs border border-black/10 rounded px-1 py-1 bg-white" @change="recalc(l)">
                <option value="0">None</option>
                <option value="1">%</option>
                <option value="2">Flat</option>
                <option value="3">Per Qty</option>
              </select>
            </td>
            <td class="px-3 py-2 text-right">
              <UINumberInput v-if="l.svc_code === '1'" sr-only label="Svc %" :min="0" :max="100" v-model="l.svc_percentage" class="text-xs text-right w-16" @update:model-value="recalc(l)" />
              <span v-else class="text-black/30">—</span>
            </td>
            <td class="px-3 py-2 text-right">
              <UINumberInput
                v-if="l.svc_code === '2' || l.svc_code === '3'"
                sr-only
                :label="l.svc_code === '3' ? 'Svc per unit' : 'Svc Flat'"
                :min="0"
                v-model="l.svc_flat_amount"
                class="text-xs text-right w-20"
                @update:model-value="recalc(l)" />
              <span v-else class="text-black/30">—</span>
            </td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(l.service_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(l.amount) }}</td>
          </tr>
          <tr v-if="lines.length === 0">
            <td colspan="10" class="px-3 py-6 text-center text-black/40">No scanned items.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex items-center justify-end gap-3">
      <span class="text-sm text-black/60">
        Total billed: <b class="tabular-nums">{{ formatCurrency(dmTotal) }}</b>
        <span class="text-xs">(service {{ formatCurrency(svcTotal) }})</span>
      </span>
      <UIButton :disabled="!canSubmit || isCompleting" @click="submit">Complete Order</UIButton>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { ServicingOrder } from "~/composables/api/types/servicing-order";
import { servicingPrice } from "~/utils/itemCosting";

const doc = inject<Ref<ServicingOrder | undefined>>("doc")!;
const route = useRoute();
const { formatCurrency } = useFormatters();
const { complete, isCompleting } = useServicingOrderMutations();

const cForm = reactive({
  supplier_code: "",
  customer_code: "",
  price_level: 0,
  remarks: "",
});

const lines = ref<Record<string, any>[]>([]);

watch(
  doc,
  (data) => {
    if (!data) return;
    cForm.remarks = data.remarks ?? "";
    lines.value = (data.lines || []).map((l: any) => {
      const line = {
        id: l.id,
        item_id: l.item_id,
        item: l.item ?? null,
        item_description: l.item_description ?? l.item?.description ?? "",
        qty: Number(l.qty) || 0,
        uom: l.uom,
        conversion: Number(l.conversion) || 1,
        // Scanned lines arrive unpriced; start from the item at the current
        // price level (0 = supplier net cost), which the office may overwrite.
        price: servicingPrice(l.item, l.uom, Number(cForm.price_level) || 0),
        svc_code: "1",
        svc_percentage: 5,
        svc_flat_amount: 0,
        service_amount: 0,
        amount: 0,
      };
      recalc(line);
      return line;
    });
  },
  { immediate: true },
);

// Changing the price level re-prices every line from its item, as picking
// each again would; a line whose item has no figure at that level is left.
watch(
  () => cForm.price_level,
  (level) => {
    for (const l of lines.value) {
      const price = servicingPrice(l.item, l.uom, Number(level) || 0);
      if (price > 0) {
        l.price = price;
        recalc(l);
      }
    }
  },
);

/**
 * Mirrors the server's SalesCalculationService::serviceCharge(). Mode 3 charges
 * the flat rate per ENTERED unit (a case counts once), not per piece. The
 * amount is qty × price with the price per ENTERED unit — no conversion.
 */
function recalc(l: Record<string, any>) {
  const amount = Math.round((Number(l.qty) || 0) * (Number(l.price) || 0) * 100) / 100;
  l.amount = amount;
  const flat = Number(l.svc_flat_amount) || 0;
  switch (Number(l.svc_code) || 0) {
    case 1:
      l.service_amount = Math.round(amount * ((Number(l.svc_percentage) || 0) / 100) * 100) / 100;
      break;
    case 2:
      l.service_amount = Math.round(flat * 100) / 100;
      break;
    case 3:
      l.service_amount = Math.round(flat * (Number(l.qty) || 0) * 100) / 100;
      break;
    default:
      l.service_amount = 0;
  }
}

const svcTotal = computed(() => lines.value.reduce((s, l) => s + (Number(l.service_amount) || 0), 0));
const dmTotal = computed(() => lines.value.reduce((s, l) => s + (Number(l.amount) || 0) + (Number(l.service_amount) || 0), 0));

const supplierSearch = ref("");
const { options: supplierOptions, isSearching: isSearchingSuppliers, selectedLabel: selectedSupplierLabel, onSelect: onSupplierSelect } =
  useServerSearch("suppliers", supplierSearch, {
    labelFn: (s: any) => `${s.code} — ${s.name}`,
    valueFn: (s: any) => s.code,
  });

const customerSearch = ref("");
const { options: customerOptions, isSearching: isSearchingCustomers, selectedLabel: selectedCustomerLabel, onSelect: onCustomerSelect } =
  useServerSearch("customers", customerSearch, {
    labelFn: (c: any) => `${c.code} — ${c.name}`,
    valueFn: (c: any) => c.code,
  });

const canSubmit = computed(() => doc.value?.doc_status_name === "COMPLETING" && !!cForm.supplier_code && !!cForm.customer_code && lines.value.length > 0);

async function submit() {
  await complete({
    id: route.params.id as string,
    payload: {
      supplier_code: cForm.supplier_code,
      customer_code: cForm.customer_code,
      price_level: Number(cForm.price_level) || 0,
      remarks: cForm.remarks,
      lines: lines.value.map((l) => ({
        id: l.id,
        price: Number(l.price) || 0,
        svc_code: Number(l.svc_code) || 0,
        svc_percentage: Number(l.svc_percentage) || 0,
        svc_flat_amount: Number(l.svc_flat_amount) || 0,
      })),
    },
  });
}
</script>
