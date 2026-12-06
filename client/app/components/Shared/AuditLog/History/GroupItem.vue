<template>
  <li class="flex items-center gap-2">
    <div class="flex items-baseline gap-2">
      <span class="text-xs text-black/40 shrink-0 w-[18ch] ">
        {{ formattedDateTime }}
      </span>
      <div class="text-sm text-black/80">
        <h4 class="font-medium inline text-black">{{ label }}</h4>
        by {{ userName }}
      </div>
    </div>
    <SharedAuditLogHistoryGroupPopover :events="events" :group-kind="groupKind" />
  </li>
</template>

<script setup lang="ts">
import { format } from "date-fns";
import { GROUP_LABELS, type AuditGroupKind } from "../groupable";

interface Props {
  events: AuditTrailEvent[];
  groupKind: AuditGroupKind;
  createdAt: string;
  groupUser: { id: number; name: string } | null;
}
const { events, groupKind, createdAt, groupUser } = defineProps<Props>();

const formattedDateTime = computed(() =>
  format(new Date(createdAt), "MMM d, yyyy 'at' h:mm a"),
);

const userName = computed(() => groupUser?.name || "unknown user");

const label = computed(() => `${GROUP_LABELS[groupKind]} (${events.length})`);
</script>
