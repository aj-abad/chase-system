<template>
  <li class="flex items-center gap-2">
    <div class="flex items-baseline gap-2">
      <span class="text-xs text-black/40 shrink-0 w-[18ch] ">
        {{ formattedDateTime }}
      </span>
      <div class="text-sm text-black/80">
        <h4 class="font-medium inline text-black">{{ label }}</h4>
        <span v-if="lineDescription" class="text-black/60"> — {{ lineDescription }}</span>
        by {{ user }}
      </div>
    </div>
    <SharedAuditLogHistoryDiffPopover
      v-if="showDiff"
      :old-values="event.old_values"
      :new-values="event.new_values" />
  </li>
</template>

<script setup lang="ts">
import { format } from "date-fns";
import { isLineItemType } from "~/components/Shared/AuditLog/groupable";

interface Props {
  event: AuditTrailEvent;
}
const { event } = defineProps<Props>();

const formattedDateTime = computed(() =>
  format(new Date(event.created_at), "MMM d, yyyy 'at' h:mm a"),
);

const user = computed(() => event.user?.name || "unknown user");

const isLineItem = computed(() => isLineItemType(event.auditable_type));

const lineDescription = computed(() => {
  if (!isLineItem.value) return null;
  const src = event.new_values ?? event.old_values ?? {};
  const desc = src["item_description"];
  return typeof desc === "string" && desc.length > 0 ? desc : null;
});

const headerActionMap: Record<string, string> = {
  posted: "Document posted",
  unposted: "Document unposted",
  cancelled: "Document cancelled",
  printed: "Document printed",
  reprinted: "Document reprinted",
  created: "Record created",
  updated: "Updated",
  deleted: "Deleted",
  // Dispatch-clearing AR surrender (a synthetic event surfaced from the
  // surrender/un-surrender domain actions).
  surrendered: "A/R surrendered",
  unsurrendered: "A/R surrender reversed",
};

const lineActionMap: Record<string, string> = {
  created: "Line item(s) added",
  updated: "Line item(s) updated",
  deleted: "Line item(s) removed",
};

const label = computed(() => {
  const map = isLineItem.value ? lineActionMap : headerActionMap;
  return map[event.action] || event.action;
});

const showDiff = computed(() => event.action === "updated");
</script>
