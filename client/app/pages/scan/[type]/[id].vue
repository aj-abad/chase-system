<template>
  <div class="h-screen flex flex-col">
    <!-- Unknown type -->
    <template v-if="!scanModule">
      <ScanTopBar>
        <template #heading><h1 class="font-medium">Unknown scan type</h1></template>
      </ScanTopBar>
      <div class="flex-1 flex items-center justify-center p-6">
        <div class="text-center max-w-md">
          <PhWarning :size="48" class="mx-auto text-amber-500 mb-3" weight="duotone" />
          <h2 class="text-lg font-medium mb-1">Unknown scan type</h2>
          <p class="text-sm text-black/50">No scan module is registered for "{{ type }}".</p>
        </div>
      </div>
    </template>

    <!-- Registered but backend not built yet -->
    <template v-else-if="!scanModule.ready">
      <ScanTopBar>
        <template #heading>
          <h1 class="font-medium">{{ scanModule.label }} #{{ id }}</h1>
        </template>
      </ScanTopBar>
      <div class="flex-1 flex items-center justify-center p-6">
        <div class="text-center max-w-md">
          <PhWarning :size="48" class="mx-auto text-amber-500 mb-3" weight="duotone" />
          <h2 class="text-lg font-medium mb-1">Scan flow not yet implemented</h2>
          <p class="text-sm text-black/50">
            {{ scanModule.label }} scan is planned but the backend scan endpoints + items resource
            haven't been built.
          </p>
        </div>
      </div>
    </template>

    <!-- Live scan flow -->
    <template v-else>
      <DevScanEmulator
        v-if="isDev && doc"
        :scan-items="doc.scan_items"
        :disabled-reason="scanDisabledReason" />

      <ScanTopBar>
        <template #heading>
          <h1 class="font-medium inline mr-2">{{ scanModule.label }} #{{ doc?.id ?? id }}</h1>
          <span
            v-if="doc"
            class="px-2 py-0.5 rounded text-xs font-medium"
            :class="isScannable ? 'bg-emerald-100 text-emerald-700' : 'bg-zinc-100 text-black/40'">
            {{ doc.doc_status_name }}
          </span>
        </template>
        <template #actions>
          <UIButton
            v-if="isDev"
            variant="secondary"
            size="sm"
            aria-label="Development siren"
            :aria-pressed="!sirenMuted"
            @click="sirenMuted = !sirenMuted">
            <template #prepend>
              <PhSpeakerSlash v-if="sirenMuted" weight="bold" />
              <PhSpeakerHigh v-else weight="bold" />
            </template>
            {{ sirenMuted ? "Siren muted" : "Siren on" }}
          </UIButton>
          <span v-if="doc?.team_lead_name" class="text-xs text-black/50 mr-1">
            Team leader: <span class="font-medium text-black/70">{{ doc.team_lead_name }}</span>
          </span>
          <UIButton
            v-if="(scanToCreate || scanModule.finishTo) && isScannable"
            @click="handleFinish"
            :disabled="isFinishing || !anythingScanned">
            Finish scanning
          </UIButton>
          <UIButton
            v-else-if="releaseSpec && isScannable"
            :disabled="isReleasing || !anythingScanned"
            @click="showReleaseModal = true">
            {{ releaseSpec.label }}
          </UIButton>
        </template>
      </ScanTopBar>

      <UIScrollArea class="flex-1 min-h-0">
        <div class="px-4 py-4 space-y-4 max-w-5xl mx-auto">
          <!-- Scan-to-create docs have no ordered target, so a progress bar
               (always 100%) would mislead — the items table carries the count. -->
          <ScanProgress v-if="!scanToCreate" :items="scanItems" />

          <ScanItemsTable
            :items="scanItems"
            :title="`${scanModule.label} Items`"
            :group-by="scanModule.groupBy ?? null"
            :highlight-id="lastScannedItemId"
            :empty-label="`No scannable items on this ${scanModule.label.toLowerCase()}.`" />
        </div>
      </UIScrollArea>

      <ScanMisscanGate
        :open="hasMisscans"
        :items="scanItems"
        :unknown-scans="unknownScans"
        :clearable="can(`${endpoint}.scan`)"
        :clearing="isClearingMisscans"
        @clear="doc && clearMisscans(doc.id)"
        @clear-unknown="clearUnknownScans" />

      <ScanTeamLeadGate
        :open="needsTeamLead"
        :saving="isSettingTeamLead"
        :error="teamLeadErrorMessage"
        @confirm="assignTeamLead" />

      <UIModal
        v-if="releaseSpec"
        v-model:open="showReleaseModal"
        :title="releaseSpec.label"
        :description="releaseConfirmMessage"
        :confirm-label="releaseSpec.label"
        :loading="isReleasing"
        @confirm="handleRelease" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { PhWarning, PhSpeakerSlash, PhSpeakerHigh } from "@phosphor-icons/vue";

definePageMeta({ layout: "scan" });

const isDev = import.meta.dev;
const route = useRoute();

const type = computed(() => route.params.type as string);
const id = computed(() => route.params.id as string);
const scanModule = computed(() => scanModuleByType(type.value));

const endpoint = computed(() => scanModule.value?.endpoint ?? "");
const ready = computed(() => scanModule.value?.ready ?? false);
const scanToCreate = computed(() => doc.value?.scan_to_create ?? scanModule.value?.scanToCreate ?? false);

const { data, suspense } = useScanDocumentQuery(endpoint, id, {
  enabled: ready,
  normalize: scanModule.value?.normalizeDocument,
});
await suspense();
const doc = computed(() => data.value ?? null);

// Refetch when the backend broadcasts (e.g. a supervisor clears misscans from
// the picklist detail page), so the gate closes and scanning re-enables here
// without a manual reload.
if (ready.value) {
  useRealtimeInvalidation({ endpoint: endpoint.value, id: () => id.value });
}

// Which statuses accept scans is per-module: committed docs (picklists) scan at
// POSTED/PRINTED; scan-to-create docs (servicing) scan while being built.
const scannableStatuses = computed(
  () => scanModule.value?.scannableStatuses ?? SCANNABLE_DOC_STATUSES,
);
const isScannable = computed(() => {
  const status = doc.value?.doc_status_name;
  return !!status && !doc.value?.scan_completed_at && scannableStatuses.value.includes(status);
});
const scanItems = computed(() => doc.value?.scan_items ?? []);

const { $toast } = useNuxtApp();
const { can } = usePermissions();
const {
  scan,
  finishScan,
  isFinishing,
  clearMisscans,
  isClearingMisscans,
  setTeamLead,
  isSettingTeamLead,
  teamLeadError,
  release,
  isReleasing,
} = useScanMutations(endpoint);

// Naming the team leader opens the session: scanning stays locked until the
// document carries one, and the release prints it as the person accountable.
const needsTeamLead = computed(
  () => !!scanModule.value?.requiresTeamLead && isScannable.value && !doc.value?.team_lead_id,
);
const teamLeadErrorMessage = computed<string | null>(
  () => (teamLeadError.value as any)?.data?.message ?? null,
);

async function assignTeamLead(teamLeadId: number) {
  if (!doc.value) return;
  await setTeamLead({ id: doc.value.id, teamLeadId });
}

// Closing the scan: create the document the pick produces (a WRR for
// picklists), then send the picker to it so it can be printed.
const releaseSpec = computed(() => scanModule.value?.release ?? null);
const showReleaseModal = ref(false);
const anythingScanned = computed(() => scanItems.value.some((i) => Number(i.scanned_qty) > 0));
const releaseConfirmMessage = computed(() => {
  const outstanding = scanItems.value.filter(
    (i) => Number(i.scanned_qty) < Number(i.ordered_qty),
  ).length;
  const tail = outstanding
    ? ` ${outstanding} line${outstanding === 1 ? "" : "s"} ${outstanding === 1 ? "is" : "are"} not fully scanned.`
    : "";
  return `${releaseSpec.value?.confirm ?? ""}${tail}`;
});

async function handleRelease() {
  if (!doc.value || !releaseSpec.value) return;
  const created = await release({ id: doc.value.id, path: releaseSpec.value.path(doc.value.id) });
  showReleaseModal.value = false;
  $toast.success(`${scanModule.value?.label ?? "Document"} released`);
  navigateTo(releaseSpec.value.next(created));
}

// Scan-to-create hand-off: close the count and pass it to the office (e.g.
// SCAN_STAGED → COMPLETING), then return the picker to the scan home.
async function handleFinish() {
  if (!doc.value) return;
  await finishScan(doc.value.id);
  if (scanModule.value?.finishTo) {
    navigateTo(`${scanModule.value.finishTo}/${doc.value.id}`);
    return;
  }
  $toast.success(`${scanModule.value?.label ?? "Document"} handed off for completion`);
  navigateTo("/scan");
}

const { lastScannedItemId, unknownScans, clearUnknownScans, sirenMuted } = useScanSession({
  doc: () => doc.value,
  // Lock scanning while misscans are unresolved — forces the user through the gate.
  enabled: () => isScannable.value && !hasMisscans.value && !needsTeamLead.value,
  scan,
});

const { hasMisscans } = useMisscans(scanItems, unknownScans);

// Mirror the scan-session `enabled` gate so the dev emulator can explain why a
// click no-ops instead of silently swallowing keystrokes.
const scanDisabledReason = computed<string | null>(() => {
  if (!doc.value) return null;
  if (!isScannable.value) {
    return `${scanModule.value?.label.toLowerCase() ?? "document"} is ${doc.value.doc_status_name}`;
  }
  if (hasMisscans.value) return "misscans must be resolved first";
  if (needsTeamLead.value) return "name the team leader first";
  return null;
});
</script>
