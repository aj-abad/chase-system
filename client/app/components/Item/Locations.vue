<template>
  <UIFormSection title="Per-Location Stock (BIN)" :cols="1" :default-open="false">
    <div v-if="rows.length" class="overflow-hidden rounded-lg border border-black/10">
      <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs text-black/50">
          <tr>
            <th class="px-4 py-2 font-medium">Location</th>
            <th class="px-4 py-2 font-medium text-right">Stock</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in rows" :key="r.id" class="border-t border-black/5">
            <td class="px-4 py-2">{{ r.legacy_location || "—" }}</td>
            <td class="px-4 py-2 text-right tabular-nums">{{ Number(r.stocks).toLocaleString() }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-else class="text-sm text-black/40">No per-location (BIN) stock recorded for this item.</p>
  </UIFormSection>
</template>

<script setup lang="ts">
import { useQuery } from "@tanstack/vue-query";

const props = defineProps<{ itemId: string | number }>();
const { $api } = useNuxtApp();

const { data } = useQuery<Record<string, any>>({
  queryKey: computed(() => ["items", String(props.itemId), "locations"]),
  queryFn: () => $api(`/items/${props.itemId}/locations`),
});

const rows = computed(() => data.value?.data ?? []);
</script>
