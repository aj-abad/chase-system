<template>
  <UIFormSection v-if="!isNew" title="Audit Log" :cols="3">
    <div class="col-span-full">
      <div v-if="isLoading && !data" class="text-sm text-black/50">Loading…</div>
      <div v-else-if="events.length === 0" class="text-sm text-black/50">No events recorded.</div>
      <SharedAuditLogHistory v-else :events="events" />
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
interface Props {
  endpoint: string;
  id: string | number;
}

const props = defineProps<Props>();

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data, isLoading } = useAuditTrailQuery(props.endpoint, () => props.id);

const events = computed<AuditTrailEvent[]>(() => {
  const raw = data.value?.events ?? [];
  const hasParentCreated = raw.some(
    (e) => e.action === "created" && String(e.auditable_id ?? "") === String(props.id),
  );

  const merged =
    hasParentCreated || !data.value?.created_at
      ? [...raw]
      : [
          ...raw,
          {
            id: -1,
            action: "created",
            user: data.value.creator
              ? { id: data.value.creator.id, name: data.value.creator.name }
              : null,
            old_values: null,
            new_values: null,
            metadata: null,
            created_at: data.value.created_at,
          } satisfies AuditTrailEvent,
        ];

  return merged.sort((a, b) => {
    const diff = new Date(b.created_at).getTime() - new Date(a.created_at).getTime();
    return diff !== 0 ? diff : Number(b.id) - Number(a.id);
  });
});
</script>
