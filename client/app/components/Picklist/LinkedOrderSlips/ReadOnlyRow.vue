<template>
  <tr class="border-t border-black/5">
    <td class="px-3 py-2 font-mono">
      <NuxtLink :to="`/transactions/order-slips/${line.order_slip_id}`" class="text-blue-600 hover:underline">
        {{ line.order_slip_id }}
      </NuxtLink>
    </td>
    <td class="px-3 py-2">{{ line.company }}</td>
    <td class="px-3 py-2 text-right tabular-nums">{{ line.items_count }}</td>
    <td class="px-3 py-2 text-right tabular-nums">{{ line.volume ?? "—" }}</td>
    <td class="px-3 py-2 text-right tabular-nums">{{ line.weight ?? "—" }}</td>
    <td class="px-3 py-2 text-right tabular-nums">
      {{ formatCurrency(line.doc_amount) }}
    </td>
  </tr>
</template>

<script setup lang="ts">
import type { PicklistLine } from "~/composables/api/types/picklist";

interface Props {
  line: PicklistLine;
}

defineProps<Props>();

const { formatCurrency } = useFormatters();
</script>
