<template>
  <template v-if="supported && selectedIds.length">
    <UIButton v-if="can(`${endpoint}.post`)" size="xs" variant="secondary" :disabled="busy" @click="postSelected">
      {{ busy ? "Posting..." : "Post selected" }}
    </UIButton>
    <UIButton v-if="can(`${endpoint}.print`)" size="xs" variant="secondary" :disabled="busy" @click="printSelected">
      Print selected
    </UIButton>
    <span v-if="feedback" role="status" class="text-black/70">{{ feedback }}</span>
  </template>
</template>

<script setup lang="ts">
import { useQueryClient } from "@tanstack/vue-query";

const props = defineProps<{ endpoint: string; selectedIds: string[] }>();
const { $api, $toast } = useNuxtApp();
const { can } = usePermissions();
const confirm = useConfirm();
const queryClient = useQueryClient();
const busy = ref(false);
const feedback = ref("");
const supported = computed(() => [
  "order-slips", "picklists", "sales-invoices", "credit-memos", "damage-memos", "stock-receivings",
  "purchase-orders", "warehouse-manifests", "pickup-authorities", "transfer-ins", "transfer-outs",
  "location-transfers", "misc-stock-ins", "misc-stock-outs", "physical-inventories", "stock-adjustments",
  "van-loadings", "servicing-orders",
  "vouchers", "credit-notes", "remittances", "ar-payments", "ar-ledgers",
  "dispatch-clearings", "cheques", "cashier-deposits", "cashier-switchings",
].includes(props.endpoint));

async function postSelected() {
  const ids = [...props.selectedIds];
  await confirm({
    title: "Post selected transactions",
    description: `Post ${ids.length} selected transaction${ids.length === 1 ? "" : "s"}? Each document must meet its posting requirements.`,
    confirmLabel: "Post selected",
    action: async () => {
      busy.value = true;
      let posted = 0;
      const failures: string[] = [];
      try {
        for (const id of ids) {
          try {
            await $api(`/${props.endpoint}/${id}/post`, { method: "POST" });
            posted++;
            queryClient.invalidateQueries({ queryKey: [props.endpoint, id] });
          } catch (err: any) {
            failures.push(`#${id}: ${err?.data?.message ?? "Posting failed"}`);
          }
        }
        feedback.value = `${posted} posted${failures.length ? `, ${failures.length} failed` : ""}`;
        queryClient.invalidateQueries({ queryKey: ["crud", props.endpoint] });
        if (failures.length) $toast.error(failures.join("\n"), { duration: 10000 });
        else $toast.success(feedback.value);
      } finally { busy.value = false; }
    },
  });
}

function printSelected() {
  if (props.selectedIds.length > 100) {
    $toast.error("Select up to 100 transactions per print batch.");
    return;
  }
  const params = new URLSearchParams();
  props.selectedIds.forEach((id) => params.append("ids[]", id));
  window.open(`${useRuntimeConfig().public.backendUrl}/print/${props.endpoint}/batch?${params}`, "_blank");
}
</script>
