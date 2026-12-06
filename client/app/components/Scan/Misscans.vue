<template>
  <div v-if="hasMisscans" class="bg-white rounded-lg border border-rose-200 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium bg-rose-50 border-b border-rose-200 ">
      <div class="flex items-center gap-2 text-rose-700">
        <h3>{{ title }}</h3>
      </div>
      <div class="flex items-center gap-3">
        <button
          v-if="unknownScans.length > 0"
          class="text-xs text-rose-600 hover:text-rose-800 cursor-pointer"
          @click="emit('clear-unknown')">
          Clear unknown
        </button>
        <button
          v-if="clearable && exceededItems.length > 0"
          class="text-xs font-medium text-rose-700 hover:text-rose-900 cursor-pointer disabled:opacity-50 disabled:cursor-default"
          :disabled="clearing"
          @click="emit('clear')">
          {{ clearing ? "Clearing…" : "Clear misscans" }}
        </button>
      </div>
    </div>

    <table class="w-full text-xs">
      <thead class="bg-zinc-50 border-b border-black/10 ">
        <tr>
          <th class="th-sm text-left w-28">Reason</th>
          <th class="th-sm text-left w-28">Code</th>
          <th class="th-sm text-left">Description</th>
          <th class="th-sm text-right w-14">Unit</th>
          <th class="th-sm text-right w-32">Detail</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="row in exceededItems"
          :key="`ex-${row.id}`"
          class="border-t border-black/5 bg-rose-50/40">
          <td class="px-3 py-2">
            <span
              class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium bg-rose-100 text-rose-700">
              Over qty
            </span>
          </td>
          <td class="px-3 py-2 text-black/60 tabular-nums">{{ row.legacyCode }}</td>
          <td class="px-3 py-2 text-black/80">{{ row.description }}</td>
          <td class="px-3 py-2 text-right text-black/60">{{ row.uom }}</td>
          <td class="px-3 py-2 text-right tabular-nums">
            <span class="text-rose-600 font-medium">+{{ formatQty(row.over) }}</span>
            <span class="text-black/40">
              ({{ formatQty(row.scanned) }} / {{ formatQty(row.ordered) }})
            </span>
          </td>
        </tr>
        <tr
          v-for="u in unknownScans"
          :key="`uk-${u.barcode}`"
          class="border-t border-black/5 bg-rose-50/40">
          <td class="px-3 py-2">
            <span
              class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium bg-amber-100 text-amber-700">
              Not on list
            </span>
          </td>
          <td class="px-3 py-2 font-mono text-black/70">{{ u.barcode }}</td>
          <td class="px-3 py-2 text-black/40 italic">Unknown item</td>
          <td class="px-3 py-2 text-right text-black/40">—</td>
          <td class="px-3 py-2 text-right tabular-nums">
            <span class="text-amber-700 font-medium">{{ u.count }}× scanned</span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup lang="ts">
import type { ScanItem, UnknownScan } from "./types";

interface Props {
  items: ScanItem[];
  unknownScans: UnknownScan[];
  title?: string;
  /** Show a "Clear misscans" action for the over-scanned lines (supervisor view). */
  clearable?: boolean;
  /** Disable the clear action while the mutation is in flight. */
  clearing?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  title: "Misscanned Items",
  clearable: false,
  clearing: false,
});

const emit = defineEmits<{
  "clear-unknown": [];
  clear: [];
}>();

const { exceededItems, hasMisscans } = useMisscans(
  () => props.items,
  () => props.unknownScans,
);

function formatQty(n: number): string {
  return new Intl.NumberFormat("en-US", { maximumFractionDigits: 2 }).format(n);
}
</script>
