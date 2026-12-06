<template>
  <UIScrollArea>
    <div class="p-6">
      <header class="mb-6">
        <h1 class="text-2xl font-medium">Scan</h1>
        <p class="mt-1 text-sm text-black/50">Select a transaction type to begin scanning</p>
      </header>

      <div class="mb-4" v-for="(items, category) in SCAN_MODULES" :key="category">
        <h2 class="mb-2 text-sm font-medium text-black/50">{{ category }}</h2>
        <div class="flex max-w-5xl">
          <ul class="grid w-full grid-cols-3 gap-2">
            <li v-for="item in items" :key="item.type">
              <button
                type="button"
                @click="openDialog(item)"
                class="w-full text-left bg-white border border-black/10 hover:bg-gray-50 p-3 rounded-xl flex items-start gap-3 cursor-pointer"
                draggable="false">
                <component :is="item.icon" class="size-5 shrink-0" weight="duotone" />
                <div class="flex w-full">
                  <h3 class="font-medium leading-tight text-lg">{{ item.label }}</h3>
                  <div class="ml-auto flex items-center">
                    <CmdkShortcut :keys="item.shortcut" />
                  </div>
                </div>
              </button>
            </li>
          </ul>
        </div>
      </div>

      <UIModal
        v-model:open="dialogOpen"
        :title="selectedItem ? `Scan ${selectedItem.label}` : 'Scan'"
        :description="
          selectedItem
            ? selectedItem.scanToCreate
              ? `Start a new ${selectedItem.label} scan session, or resume one in progress`
              : `Select a ${selectedItem.label} to scan for`
            : undefined
        ">
        <!-- Scan-to-create modules build the document by scanning, so there may
             be nothing to pick yet — offer a fresh session, plus the picker to
             resume an in-progress one. -->
        <div v-if="selectedItem?.scanToCreate" class="mb-3">
          <UIButton class="w-full justify-center" @click="startSession" :disabled="isOpeningSession">
            + Start new scan session
          </UIButton>
          <p class="mt-3 text-xs text-black/40">Or resume an in-progress session:</p>
        </div>
        <template v-if="canStartReceiving">
          <ScanReceivingSession @created="onSelect" />
          <p class="mb-2 text-xs text-black/60">Or resume an unfinished receiving:</p>
        </template>
        <ScanPicker
          v-if="selectedItem"
          :key="selectedItem.endpoint"
          :module="selectedItem"
          @select="onSelect" />
        <template #footer>
          <UIButton variant="secondary" @click="dialogOpen = false">Cancel</UIButton>
        </template>
      </UIModal>
    </div>
  </UIScrollArea>
</template>

<script setup lang="ts">
import type { ScanModule } from "~/components/Scan/types";

const dialogOpen = ref(false);
const selectedItem = ref<ScanModule | null>(null);
const { can } = usePermissions();
const canStartReceiving = computed(() => selectedItem.value?.startsFromPo && can('stock-receivings.create') && can('purchase-orders.view'));

function openDialog(item: ScanModule) {
  selectedItem.value = item;
  dialogOpen.value = true;
}

function onSelect(record: Record<string, any>) {
  if (!selectedItem.value) return;
  dialogOpen.value = false;
  navigateTo(`/scan/${selectedItem.value.type}/${record.id}`);
}

// Open a fresh scan-to-create session and jump straight into it. The created
// document's id may be at the root or under `order` (servicing's detail shape).
const sessionEndpoint = computed(() => selectedItem.value?.endpoint ?? "");
const { scanSession, isOpeningSession } = useScanMutations(sessionEndpoint);

async function startSession() {
  if (!selectedItem.value) return;
  const created = await scanSession({});
  const newId = created?.order?.id ?? created?.id;
  if (!newId) return;
  dialogOpen.value = false;
  navigateTo(`/scan/${selectedItem.value.type}/${newId}`);
}

// Generate commands from the shared registry
const commands = SCAN_MODULE_LIST.map((item) => ({
  id: `scan-${item.type}`,
  name: `Scan: ${item.label}`,
  group: "Scan",
  shortcut: item.shortcut,
  action: () => openDialog(item),
}));

useCommands(commands);
</script>
