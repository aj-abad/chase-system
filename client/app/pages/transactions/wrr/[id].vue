<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Warehouse Release Report" :rawEntityData="wrr">
        <template #back-button>
          <UIBackButton to="/transactions/wrr" />
        </template>
        <template #extra-details>
          <span v-if="wrr" class="text-sm text-black/60">
            Picklist #{{ wrr.picklist_no }} — {{ wrr.team_lead_name }}
          </span>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <WarehouseManifestActions v-if="wrr" />
        </template>
      </SharedDetailsPageTopBar>

      <div v-if="!wrr" class="py-8 text-center text-black/40">Loading...</div>

      <div v-else class="space-y-4 pb-2">
        <UIFormSection title="WRR Info" :default-open="true" :cols="3">
          <UIReadOnlyField label="WRR #" :value="wrr.id" />
          <UIReadOnlyField label="Picklist #" :value="wrr.picklist_no" />
          <UIReadOnlyField label="Team Leader" :value="wrr.team_lead_name" />
          <UIReadOnlyField label="Created" :value="formatDate(wrr.created_at)" />
          <UIReadOnlyField label="Dispatch Ref" :value="wrr.do_ref_no || '—'" />
          <UIReadOnlyField label="Remittance Ref" :value="wrr.rs_ref_no || '—'" />
        </UIFormSection>

        <!-- Documents (proto-invoices), each with its Invoice Item List -->
        <WarehouseManifestInvoiceItemList
          v-for="(doc, docIndex) in wrr.documents"
          :key="doc.id"
          :doc="doc"
          :index="docIndex"
          :wrr-id="wrr.id"
          :editable="linesEditable" />

        <div v-if="wrr.documents?.length === 0" class="py-8 text-center text-black/40">
          No documents in this WRR.
        </div>

        <WarehouseManifestScanProgress v-if="(wrr.line_items?.length ?? 0) > 0" />

        <SharedAuditLog endpoint="warehouse-manifests" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
const route = useRoute();

const { data: wrr, suspense } = useWarehouseManifestQuery(route.params.id as string);
await suspense();

useRealtimeInvalidation({ endpoint: "warehouse-manifests", id: () => route.params.id as string });

useHead({
  title: computed(() => `WRR #${wrr.value?.id ?? ""}`),
});

const docStatus = computed(() => wrr.value?.doc_status_name ?? null);

// Lines are correctable only while the release is still OPEN and nothing
// downstream has consumed it. The server enforces the same rule; this just
// keeps the Edit button off a document that would be refused.
const linesEditable = computed(
  () => docStatus.value === "OPEN" && !wrr.value?.do_ref_no && !wrr.value?.rs_ref_no,
);

provide("doc", wrr);

const { formatDate } = useFormatters();
</script>
