<template>
  <div class="flex gap-2">
    <template v-if="menuActions.length === 1">
      <UIButton :variant="menuActions[0]!.variant" @click="menuActions[0]!.action()">
        <template v-if="menuActions[0]!.icon" #prepend>
          <component :is="menuActions[0]!.icon" weight="bold" />
        </template>
        {{ menuActions[0]!.label }}
      </UIButton>
    </template>

    <UIButton
      v-if="primaryAction"
      :variant="primaryAction.variant"
      @click="primaryAction.action()">
      <template v-if="primaryAction.icon" #prepend>
        <component :is="primaryAction.icon" weight="bold" />
      </template>
      {{ primaryAction.label }}
    </UIButton>
    <DropdownMenuRoot v-if="menuActions.length > 1">
      <DropdownMenuTrigger
        class="size-10 aspect-square rounded-full hover:bg-black/5 text-black/80 hover:text-black/60 cursor-pointer p-2 flex items-center justify-center"
        aria-label="More actions">
        <PhDotsThree weight="bold" :size="20" />
      </DropdownMenuTrigger>
      <DropdownMenuPortal>
        <DropdownMenuContent
          align="end"
          :side-offset="4"
          class="z-50 min-w-40 rounded-lg border border-black/10 bg-white p-1 shadow-lg">
          <DropdownMenuItem
            v-for="action in menuActions"
            :key="action.id"
            :class="[
              'flex items-center gap-2 rounded-md px-2 py-1.5 text-sm cursor-pointer outline-none data-highlighted:bg-zinc-100',
              action.variant === 'destructive' ? 'text-red-800 data-highlighted:bg-rose-50' : '',
            ]"
            @select="action.action()">
            <component :is="action.icon" v-if="action.icon" weight="bold" class="size-4" />
            {{ action.label }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenuPortal>
    </DropdownMenuRoot>
    <UIModal
      v-model:open="showReleaseModal"
      title="Release to WRR"
      :description="releaseDescription"
      confirm-label="Release to WRR"
      :loading="isReleasing"
      @confirm="releasePicklist">
      <SharedSelectTeamLead v-if="!doc?.team_lead_id" v-model="releaseTeamLeadId" />
    </UIModal>
    <UIModal
      v-model:open="showCancelModal"
      title="Cancel Picklist"
      description="This action cannot be undone."
      confirm-label="Cancel Picklist"
      @confirm="cancelPicklist">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Picklist"
      description="Reverts this picklist to OPEN. Blocked if any WRR or sales invoice is already posted or printed."
      confirm-label="Unpost"
      @confirm="unpostPicklist">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import {
  DropdownMenuRoot,
  DropdownMenuTrigger,
  DropdownMenuPortal,
  DropdownMenuContent,
  DropdownMenuItem,
} from "reka-ui";
import { PhFloppyDisk, PhPlus, PhPencilSimple, PhCaretDown, PhDotsThree } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type { Picklist, PicklistPayload, PicklistSelectedOs, PicklistUpdatePayload } from "~/composables/api/types/picklist";

const doc = inject<Ref<Picklist | null>>("doc")!;
const form = inject<PicklistPayload>("form")!;
const selectedOsList = inject<Ref<PicklistSelectedOs[]>>("selectedOsList")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, unpost, cancel, release, isReleasing } = usePicklistMutations();
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

const hasRelatedDocs = computed(() => false);

function printPicklist() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/picklists/${route.params.id}`, "_blank");
}

async function postPicklist() {
  await post(route.params.id as string);
}

// Closing the pick from the office: the WRR is what the picked goods become,
// and creating it releases the picklist. The scan station can do the same from
// /scan — before this there was no way to get there at all.
const showReleaseModal = ref(false);
const releaseTeamLeadId = ref<number | null>(null);

const scannedLines = computed(
  () => doc.value?.scan_items?.filter((i: any) => Number(i.scanned_qty) > 0) ?? [],
);
const canRelease = computed(() => scannedLines.value.length > 0);

const releaseDescription = computed(() => {
  const short =
    doc.value?.scan_items?.filter((i: any) => Number(i.scanned_qty) < Number(i.ordered_qty))
      .length ?? 0;
  const tail = short
    ? ` ${short} line${short === 1 ? "" : "s"} ${short === 1 ? "is" : "are"} not fully scanned; the rest stays outstanding on the order slips.`
    : "";
  return `Creates the Warehouse Release Report from what was scanned and releases this picklist.${tail}`;
});

async function releasePicklist() {
  try {
    const wrr = await release({
      id: route.params["id"] as string,
      teamLeadId: releaseTeamLeadId.value,
    });
    showReleaseModal.value = false;
    navigateTo(`/transactions/wrr/${wrr.id}`);
  } catch {
    // Toasted globally; keep the modal open so a missing team lead can be set.
  }
}

const showCancelModal = ref(false);
const cancelReason = ref("");

async function cancelPicklist() {
  try {
    await cancel({ id: route.params["id"] as string, reason: cancelReason.value });
    showCancelModal.value = false;
    cancelReason.value = "";
  } catch {
    // Error is toasted globally by MutationCache.onError; keep the modal open
    // so the user can correct the reason and retry.
  }
}

const showUnpostModal = ref(false);
const unpostReason = ref("");

async function unpostPicklist() {
  try {
    await unpost({ id: route.params["id"] as string, reason: unpostReason.value });
    showUnpostModal.value = false;
    unpostReason.value = "";
  } catch {
    // Error is toasted globally (e.g. blocked by posted WRR); keep modal open.
  }
}

type AvailableAction = {
  id: string;
  label: string;
  variant?: "primary" | "secondary" | "destructive";
  icon?: Component;
  action: () => void | Promise<void>;
};

const availableActions = computed<AvailableAction[]>(() => {
  // Edit mode: only Save + Cancel — lifecycle actions are hidden until the user
  // commits or discards their changes.
  if (isEditing.value) {
    return [
      {
        id: "save",
        label: isNew.value ? "Create Picklist" : "Save",
        variant: "primary",
        icon: isNew.value ? PhPlus : PhFloppyDisk,
        action: save,
      },
      {
        id: "cancel-edit",
        variant: "secondary",
        label: "Cancel",
        action: () => docForm.cancelEdit(),
      },
    ];
  }

  // View mode: status-driven lifecycle actions, plus an Edit button when the
  // document's status still permits editing.
  const status = doc.value?.doc_status_name;
  const acts: AvailableAction[] = [];

  if (status === "OPEN") {
    acts.push(
      { id: "post", label: "Post", action: postPicklist },
      {
        id: "cancel",
        label: "Cancel Picklist",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  // RELEASED is included for Print (the pick sheet stays reprintable) but not
  // for Unpost — a released picklist must have its WRR cancelled first, which
  // returns it to POSTED. The backend enforces this either way.
  if ((status === "POSTED" || status === "PRINTED") && canRelease.value) {
    acts.push({
      id: "release",
      label: "Release to WRR",
      variant: "primary",
      action: () => {
        showReleaseModal.value = true;
      },
    });
  }

  if (status === "POSTED" || status === "PRINTED" || status === "RELEASED") {
    acts.push({
      id: "print",
      label: "Print",
      action: printPicklist,
    });
    if ((status === "POSTED" || status === "PRINTED") && !hasRelatedDocs.value) {
      acts.push({
        id: "unpost",
        label: "Unpost",
        variant: "destructive",
        action: () => {
          showUnpostModal.value = true;
        },
      });
    }
  }

  if (statusEditable.value) {
    acts.push({
      id: "edit",
      label: "Edit",
      variant: "primary",
      icon: PhPencilSimple,
      action: () => docForm.beginEdit(),
    });
  }

  return acts;
});

const primaryAction = computed<AvailableAction | null>(() => {
  const acts = availableActions.value;
  const preferredOrder = ["save", "edit", "release", "unpost", "print"];
  for (const id of preferredOrder) {
    const match = acts.find((a) => a.id === id);
    if (match) return match;
  }
  return acts[0] ?? null;
});

const menuActions = computed(() =>
  availableActions.value.filter((a) => a.id !== primaryAction.value?.id),
);

useCommands(
  computed(() => {
    if (isNew.value) return [];
    const status = doc.value?.doc_status_name;
    if (!status) return [];
    const cmds = [];
    if (status === "OPEN") {
      cmds.push(
        {
          id: "pl-post",
          name: "Post Picklist",
          group: "Picklist",
          shortcut: "a o",
          action: postPicklist,
        },
        {
          id: "pl-cancel",
          name: "Cancel Picklist",
          group: "Picklist",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if ((status === "POSTED" || status === "PRINTED") && canRelease.value) {
      cmds.push({
        id: "pl-release",
        name: "Release to WRR",
        group: "Picklist",
        shortcut: "a r",
        action: () => {
          showReleaseModal.value = true;
        },
      });
    }
    if (status === "POSTED" || status === "PRINTED" || status === "RELEASED") {
      cmds.push({
        id: "pl-print",
        name: "Print Picklist",
        group: "Picklist",
        shortcut: "a p",
        action: printPicklist,
      });
    }
    if ((status === "POSTED" || status === "PRINTED") && !hasRelatedDocs.value) {
      cmds.push({
        id: "pl-unpost",
        name: "Unpost Picklist",
        group: "Picklist",
        shortcut: "a u",
        action: () => {
          showUnpostModal.value = true;
        },
      });
    }
    return cmds;
  }),
);

async function save() {
  if (isNew.value) {
    if (selectedOsList.value.length === 0) return;
    const payload: PicklistPayload = {
      ...form,
      invoicing: form.picklist_type === "delivery" ? form.invoicing : "per_order",
      order_slip_ids: selectedOsList.value.map((o) => o.id),
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/picklists/${created.id}`);
    return;
  }

  // Existing OPEN picklist: persist editable header metadata only. Structural
  // fields (type, invoicing, customer, OS set) are locked after creation.
  // buildPatch sends only the changed editable fields + baseline so the server
  // can field-merge concurrent edits and 409 only on a real same-field collision.
  const updated = await update({
    id: route.params["id"] as string,
    payload: docForm.buildPatch() as PicklistUpdatePayload,
  });
  docForm.captureBaseline(updated as { updated_at?: string | null });
  docForm.endEdit();
}
</script>
