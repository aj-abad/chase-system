<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>{{ title }}</h3>
    </div>

    <div class="overflow-hidden bg-white">
      <table class="w-full text-xs">
        <thead class="bg-zinc-50 border-b border-black/10 ">
          <tr>
            <th class="th-sm text-left w-20">Code</th>
            <th class="th-sm text-left">Description</th>
            <th class="th-sm text-right w-14">Unit</th>
            <th class="th-sm text-right w-48">Scanned / Ordered</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="displayGroups.length === 0">
            <td colspan="4" class="px-3 py-4 text-center text-black/40">{{ emptyLabel }}</td>
          </tr>
          <template v-for="group in displayGroups" :key="group.key">
            <tr v-if="group.header" class="bg-zinc-50/70 border-t border-black/10">
              <td colspan="4" class="py-2 px-3">
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2 font-medium">
                    <span>{{ group.header }}</span>
                  </div>
                  <div class="tabular-nums text-black/60">
                    {{ formatQty(group.scanned) }} / {{ formatQty(group.ordered) }}
                  </div>
                </div>
              </td>
            </tr>
            <tr
              v-for="row in group.items"
              :key="row.id"
              :class="[
                rowClass(row),
                highlightId === row.id ? 'ring-2 ring-inset ring-blue-400' : '',
              ]"
              class="border-t border-black/5 transition-colors duration-300">
              <td class="px-3 py-2 text-black/60 tabular-nums">
                {{ row.item?.code ?? "—" }}
              </td>
              <td class="px-3 py-2 text-black/80">{{ row.item_description }}</td>
              <td class="px-3 py-2 text-right text-black/60">{{ row.uom }}</td>
              <td class="px-3 py-2 text-right tabular-nums">
                <span :class="qtyClass(row)">{{ formatQty(row.scanned_qty) }}</span>
                <span class="text-black/40"> / {{ formatQty(row.ordered_qty) }}</span>
              </td>
            </tr>
          </template>
        </tbody>
        <tfoot
          v-if="displayGroups.length > 0"
          class="border-t border-black/10 bg-zinc-50 font-medium">
          <tr>
            <td colspan="3" class="px-3 py-2 text-right text-black/60">Total</td>
            <td class="px-3 py-2 text-right tabular-nums">
              <span :class="totalQtyClass">{{ formatQty(totals.scanned) }}</span>
              <span class="text-black/40"> / {{ formatQty(totals.ordered) }}</span>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { ScanItem } from "./types";

interface Props {
  items: ScanItem[];
  title?: string;
  /** Group rows under supplier headers, or render a flat list (default). */
  groupBy?: "supplier" | null;
  /** Scan-item id to ring-highlight (the last successful scan). */
  highlightId?: number | null;
  emptyLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
  title: "Items",
  groupBy: null,
  highlightId: null,
  emptyLabel: "No scannable items on this document.",
});

interface DisplayGroup {
  key: string;
  /** Group heading, or null for a flat (ungrouped) list. */
  header: string | null;
  items: ScanItem[];
  ordered: number;
  scanned: number;
}

const displayGroups = computed<DisplayGroup[]>(() => {
  if (props.items.length === 0) return [];

  if (props.groupBy !== "supplier") {
    const items = [...props.items].sort(byDescription);
    return [{ key: "__all__", header: null, items, ...sumQty(items) }];
  }

  const map = new Map<string, DisplayGroup>();
  for (const si of props.items) {
    const supplier = si.item?.supplier;
    const key = supplier?.id != null ? String(supplier.id) : "__none__";
    let group = map.get(key);
    if (!group) {
      group = { key, header: supplier?.name ?? "Unassigned", items: [], ordered: 0, scanned: 0 };
      map.set(key, group);
    }
    group.items.push(si);
    group.ordered += Number(si.ordered_qty) || 0;
    group.scanned += Number(si.scanned_qty) || 0;
  }

  for (const g of map.values()) g.items.sort(byDescription);
  return Array.from(map.values()).sort((a, b) => (a.header ?? "").localeCompare(b.header ?? ""));
});

const totals = computed(() => sumQty(props.items));

const totalQtyClass = computed(() => {
  const { scanned, ordered } = totals.value;
  if (props.items.some((si) => Number(si.scanned_qty) > Number(si.ordered_qty)))
    return "text-rose-600";
  if (scanned >= ordered && ordered > 0) return "text-emerald-600";
  if (scanned > 0) return "text-amber-700";
  return "text-black/60";
});

function byDescription(a: ScanItem, b: ScanItem): number {
  return (a.item_description ?? "").localeCompare(b.item_description ?? "");
}

function sumQty(items: ScanItem[]): { ordered: number; scanned: number } {
  let ordered = 0;
  let scanned = 0;
  for (const si of items) {
    ordered += Number(si.ordered_qty) || 0;
    scanned += Number(si.scanned_qty) || 0;
  }
  return { ordered, scanned };
}

function rowClass(si: ScanItem): string {
  const s = Number(si.scanned_qty) || 0;
  const o = Number(si.ordered_qty) || 0;
  if (s > o) return "bg-rose-50/60";
  if (s >= o && o > 0) return "bg-emerald-50/50";
  if (s > 0) return "bg-amber-50/40";
  return "";
}

function qtyClass(si: ScanItem): string {
  const s = Number(si.scanned_qty) || 0;
  const o = Number(si.ordered_qty) || 0;
  if (s > o) return "text-rose-600 font-medium";
  if (s >= o && o > 0) return "text-emerald-600 font-medium";
  if (s > 0) return "text-amber-700 font-medium";
  return "text-black/60";
}

function formatQty(n: number): string {
  return new Intl.NumberFormat("en-US", { maximumFractionDigits: 2 }).format(n);
}
</script>
