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
      :disabled="isCreating || isUpdating"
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
      v-model:open="showCancelModal"
      title="Cancel Order Slip"
      description="This action cannot be undone."
      confirm-label="Cancel Order Slip"
      @confirm="cancelOS">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Order Slip"
      description="Reverts this order slip to OPEN. Blocked if any referencing picklist, WRR, or sales invoice is already posted or printed."
      confirm-label="Unpost"
      @confirm="unpostOS">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhDotsThree, PhFloppyDisk, PhPencilSimple, PhPlus } from "@phosphor-icons/vue";
import {
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuPortal,
  DropdownMenuRoot,
  DropdownMenuTrigger,
} from "reka-ui";
import type { Component } from "vue";

const doc = inject<Ref<OrderSlip | SalesInvoice | undefined>>("doc")!;
const form = inject<Partial<OrderSlip> | Partial<SalesInvoice>>("form")!;
const lineItems = inject<Ref<OrderSlipItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost, isCreating, isUpdating } = useOrderSlipMutations();
const confirm = useConfirm();
const { isEditing } = docForm;
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");

const hasRelatedDocs = computed(() => {
  const d = doc.value as OrderSlip | undefined;
  if (!d) return false;
  return (
    [d.picklists, d.warehouseManifestDocuments, d.salesInvoices].filter(Boolean).flat().length > 0
  );
});

function printOS() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/order-slips/${route.params.id}`, "_blank");
}

async function postOS() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Post Order Slip",
    description: `Confirm posting order slip #${docNo}?`,
    confirmLabel: "Post",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting order slip...",
  });
}

const showCancelModal = ref(false);
const cancelReason = ref("");

async function cancelOS() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");

async function unpostOS() {
  await unpost({ id: route.params.id as string, reason: unpostReason.value });
  showUnpostModal.value = false;
  unpostReason.value = "";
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
        label: isNew.value ? "Create Order Slip" : "Save",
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
      { id: "post", label: "Post", action: postOS },
      {
        id: "cancel",
        label: "Cancel Order Slip",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  if (status === "POSTED" || status === "PRINTED") {
    acts.push({
      id: "print",
      label: status === "PRINTED" ? "Reprint" : "Print",
      action: printOS,
    });
    if (!hasRelatedDocs.value) {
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
  const preferredOrder = ["save", "edit", "unpost", "print"];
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
          id: "os-post",
          name: "Post Order Slip",
          group: "Order Slip",
          shortcut: "a o",
          action: postOS,
        },
        {
          id: "os-cancel",
          name: "Cancel Order Slip",
          group: "Order Slip",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED" || status === "PRINTED") {
      cmds.push({
        id: "os-print",
        name: "Print Order Slip",
        group: "Order Slip",
        shortcut: "a p",
        action: printOS,
      });
    }
    if ((status === "POSTED" || status === "PRINTED") && !hasRelatedDocs.value) {
      cmds.push({
        id: "os-unpost",
        name: "Unpost Order Slip",
        group: "Order Slip",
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
    // Create sends the full document — no baseline to diff against yet.
    const payload: OrderSlipPayload = {
      ...(form as Omit<OrderSlipPayload, "items">),
      items: docForm.mappedItems() as OrderSlipPayload["items"],
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/order-slips/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<OrderSlipPayload>,
    });
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
