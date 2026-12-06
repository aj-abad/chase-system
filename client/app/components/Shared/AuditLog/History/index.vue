<template>
  <ol class="flex flex-col gap-4">
    <template v-for="row in rows" :key="row.id">
      <SharedAuditLogHistoryItem v-if="row.kind === 'single'" :event="row.event" />
      <SharedAuditLogHistoryGroupItem
        v-else
        :events="row.events"
        :group-kind="row.groupKind"
        :created-at="row.created_at"
        :group-user="row.user" />
    </template>
  </ol>
</template>

<script setup lang="ts">
import { buildAuditRows } from "../groupable";

interface Props {
  events: AuditTrailEvent[];
}
const { events } = defineProps<Props>();

// Coalesce bursts of same-user child-row events (line adds, scans) into single
// summary rows; see groupable.ts for which event types group and why.
const rows = computed(() => buildAuditRows(events));
</script>
