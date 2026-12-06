<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>Returns</h3>
      <span class="text-xs text-black/40">
        {{ editable ? "Enter returned quantity per item" : "Recorded returns" }}
      </span>
    </div>
    <table class="w-full text-xs">
      <thead class="bg-zinc-50 border-b border-black/10 ">
        <tr>
          <th class="th-sm text-left w-10">#</th>
          <th class="th-sm text-left">Item</th>
          <th class="th-sm text-right w-[12ch]">Out Qty</th>
          <th class="th-sm text-right w-[12ch]">In Qty</th>
          <th class="th-sm text-right w-[12ch]">Sold Qty</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(line, index) in returnItems" :key="index" class="border-t border-black/5">
          <td class="px-3 py-2 text-black/40">{{ index + 1 }}</td>
          <td class="px-3 py-2">{{ line.item_description || `Item #${line.item_id}` }}</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ line.out_qty }}</td>
          <td class="px-3 py-2 text-right">
            <UINumberInput
              v-if="editable"
              sr-only
              label="In Qty"
              :min="0"
              :max="Number(line.out_qty) || 0"
              v-model="line.in_qty"
              class="text-xs text-right w-20" />
            <span v-else class="tabular-nums">{{ line.in_qty }}</span>
          </td>
          <td class="px-3 py-2 text-right tabular-nums">
            {{ (Number(line.out_qty) || 0) - (Number(line.in_qty) || 0) }}
          </td>
        </tr>
        <tr v-if="returnItems.length === 0">
          <td colspan="5" class="px-3 py-6 text-center text-black/40">No return items.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup lang="ts">
import type { VanLoading } from "~/composables/api/types/van-loading";

const doc = inject<Ref<VanLoading | undefined>>("doc")!;
const returnItems = inject<Ref<Record<string, any>[]>>("returnItems")!;

// In-qty is only editable while the van is RELEASED (returns not yet posted).
const editable = computed(() => doc.value?.status === "RELEASED");
</script>
