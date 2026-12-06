<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>Linked Orders</h3>
    </div>

    <div class="overflow-hidden bg-white">
      <table class="w-full text-xs">
        <thead class="bg-zinc-50 border-b border-black/10 ">
          <tr>
            <th class="th-sm text-left">OS #</th>
            <th class="th-sm text-left">Customer</th>
            <th class="th-sm text-right">Items</th>
            <th class="th-sm text-right">Volume</th>
            <th class="th-sm text-right">Weight</th>
            <th class="th-sm text-right">Amount</th>
            <th v-if="!readonly" class="th-sm w-10"></th>
          </tr>
        </thead>
        <tbody>
          <template v-if="readonly">
            <PicklistLinkedOrderSlipsReadOnlyRow
              v-for="line in lines"
              :key="line.id"
              :line="line" />
          </template>
          <template v-else>
            <PicklistLinkedOrderSlipsEditableRow
              v-for="(os, index) in selectedOsList"
              :key="os.id"
              :selected="os"
              @remove="removeOs(index)" />
            <PicklistLinkedOrderSlipsNewRow
              v-if="showNewOsRow"
              ref="newOsRowRef"
              :excluded-ids="selectedOsIds"
              @select="onOsSelect"
              @cancel="showNewOsRow = false" />
          </template>
          <PicklistLinkedOrderSlipsEmptyState :readonly="!!readonly" :isEmpty="isEmpty" />
        </tbody>
        <tfoot
          v-if="!readonly || lines.length > 0"
          class="border-t border-black/10 bg-zinc-50 font-medium">
          <tr>
            <td v-if="!readonly" colspan="2">
              <div class="px-3 py-2">
                <UIButton @click="addOsRow" size="sm" :disabled="showNewOsRow">
                  <template #prepend><PhPlus weight="bold" class="size-3" /></template>
                  Add Order Slip
                </UIButton>
              </div>
            </td>
            <td v-else colspan="2" class="px-3 py-2 text-right text-black/60">Total</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ totalItems ?? "—" }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ totalVolume ?? "—" }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ totalWeight ?? "—" }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(totalAmount) }}</td>
            <td v-if="!readonly"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhPlus } from "@phosphor-icons/vue";
import type { Ref } from "vue";
import type { Picklist, PicklistSelectedOs } from "~/composables/api/types/picklist";

const props = defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<Picklist | null>>("doc")!;
const selectedOsList = inject<Ref<PicklistSelectedOs[]>>("selectedOsList")!;
const { formatCurrency } = useFormatters();

const lines = computed(() => doc.value?.lines ?? []);

const showNewOsRow = ref(false);
const newOsRowRef = ref<{ focus: () => void } | null>(null);

const selectedOsIds = computed(() => new Set(selectedOsList.value.map((o) => o.id)));

const isEmpty = computed(() => {
  if (props.readonly) return lines.value.length === 0;
  return selectedOsList.value.length === 0 && !showNewOsRow.value;
});

function sumField(field: "items_count" | "volume" | "weight"): number | null {
  const rows = props.readonly
    ? lines.value.map((l) => l[field])
    : selectedOsList.value.map((o) => o[field] ?? null);
  if (rows.length === 0) return null;
  let total = 0;
  let anyDefined = false;
  for (const value of rows) {
    if (value != null) {
      total += Number(value) || 0;
      anyDefined = true;
    }
  }
  return anyDefined ? total : null;
}

const totalItems = computed(() => sumField("items_count"));
const totalVolume = computed(() => sumField("volume"));
const totalWeight = computed(() => sumField("weight"));
const totalAmount = computed(() =>
  props.readonly
    ? lines.value.reduce((sum, l) => sum + (Number(l.doc_amount) || 0), 0)
    : selectedOsList.value.reduce((sum, o) => sum + (Number(o.os_amount) || 0), 0),
);

function addOsRow() {
  showNewOsRow.value = true;
  nextTick(() => newOsRowRef.value?.focus());
}

function onOsSelect(os: Record<string, any>) {
  selectedOsList.value = [
    ...selectedOsList.value,
    {
      id: os.id,
      customer_name: os.customer?.name ?? "—",
      os_amount: Number(os.os_amount) || 0,
      items_count: os.items_count ?? null,
      volume: os.volume ?? null,
      weight: os.weight ?? null,
    },
  ];
  showNewOsRow.value = false;
}

function removeOs(index: number) {
  const updated = [...selectedOsList.value];
  updated.splice(index, 1);
  selectedOsList.value = updated;
}
</script>
