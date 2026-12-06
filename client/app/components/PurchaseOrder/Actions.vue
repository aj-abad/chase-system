<template>
  <div class="flex gap-2">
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
    <template v-else-if="menuActions.length === 1">
      <UIButton :variant="menuActions[0]!.variant" @click="menuActions[0]!.action()">
        <template v-if="menuActions[0]!.icon" #prepend>
          <component :is="menuActions[0]!.icon" weight="bold" />
        </template>
        {{ menuActions[0]!.label }}
      </UIButton>
    </template>

    <UIModal
      v-model:open="showCancelModal"
      title="Cancel Purchase Order"
      description="This action cannot be undone."
      confirm-label="Cancel Purchase Order"
      @confirm="cancelPo">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Purchase Order"
      description="Reverts this purchase order to OPEN. Blocked if a stock receiving has been created against it."
      confirm-label="Unpost"
      @confirm="unpostPo">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showCloseModal"
      title="Close Purchase Order"
      description="Ends this order. Any quantity still outstanding is given up on."
      confirm-label="Close P.O."
      @confirm="closePo">
      <UIInput
        v-model="closeReason"
        label="Reason for closing"
        placeholder="Fully received, supplier short, cancelled..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showPrintModal"
      title="Print Purchase Order"
      description="The supplier's copy lists what is being ordered; the internal copy also lists what it costs.">
      <template #footer>
        <UIButton variant="secondary" @click="printPo(false)">Without cost</UIButton>
        <UIButton @click="printPo(true)">With cost</UIButton>
      </template>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhDotsThree, PhFloppyDisk, PhPencilSimple, PhPlus, PhTrash } from "@phosphor-icons/vue";
import {
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuPortal,
  DropdownMenuRoot,
  DropdownMenuTrigger,
} from "reka-ui";
import type { Component } from "vue";
import type {
  PurchaseOrderItemPayload,
  PurchaseOrderPayload,
} from "~/composables/api/types/purchase-order";

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<PurchaseOrderPayload>>("form")!;
const lineItems = inject<Ref<PurchaseOrderItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { create, update, post, cancel, unpost, remove, close, reopen } = usePurchaseOrderMutations();
const confirm = useConfirm();

async function deletePo() {
  const ok = await confirm({
    title: "Delete Purchase Order",
    description: `Delete purchase order #${doc.value?.id ?? route.params.id}? This cannot be undone.`,
    confirmLabel: "Delete",
    action: () => remove(route.params.id as string),
    feedbackToast: "Deleting purchase order...",
  });
  if (ok) navigateTo("/transactions/purchase-orders");
}
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

// "With Cost?" — the supplier's copy lists what is being ordered, the internal
// copy also lists what it costs. Asking is cheaper than printing the wrong one.
function printPo(withCost = true) {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  const query = withCost ? "" : "?with_cost=0";
  window.open(`${backendUrl}/print/purchase-orders/${route.params.id}${query}`, "_blank");
  showPrintModal.value = false;
}

const showPrintModal = ref(false);

const showCloseModal = ref(false);
const closeReason = ref("");
async function closePo() {
  await close({ id: route.params.id as string, reason: closeReason.value });
  showCloseModal.value = false;
  closeReason.value = "";
}

async function reopenPo() {
  await confirm({
    title: "Reopen Purchase Order",
    description: "Return this order to POSTED so receiving can continue?",
    confirmLabel: "Reopen",
    action: () => reopen(route.params.id as string),
    feedbackToast: "Reopening...",
  });
}

async function postPo() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Post Purchase Order",
    description: `Confirm posting purchase order #${docNo}?`,
    confirmLabel: "Post",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting purchase order...",
  });
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelPo() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostPo() {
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
        label: isNew.value ? "Create Purchase Order" : "Save",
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
      { id: "post", label: "Post", action: postPo },
      {
        id: "cancel",
        label: "Cancel Purchase Order",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
      { id: "delete", label: "Delete", variant: "destructive", icon: PhTrash, action: deletePo },
    );
  }

  if (status === "POSTED" || status === "PRINTED") {
    acts.push(
      {
        id: "print",
        label: status === "PRINTED" ? "Reprint" : "Print",
        action: () => {
          showPrintModal.value = true;
        },
      },
      // Close ends a PO the buyer is done with, whether it was fully received or
      // the outstanding balance is being abandoned.
      {
        id: "close",
        label: "Close P.O.",
        action: () => {
          showCloseModal.value = true;
        },
      },
      {
        id: "unpost",
        label: "Unpost",
        variant: "destructive",
        action: () => {
          showUnpostModal.value = true;
        },
      },
    );
  }

  // A PO closed by mistake would otherwise be stuck: a posted PO cannot be
  // deleted, and unpost does not accept CLOSED.
  if (status === "CLOSED") {
    acts.push(
      { id: "reopen", label: "Reopen", variant: "primary", action: reopenPo },
      {
        id: "print",
        label: "Reprint",
        action: () => {
          showPrintModal.value = true;
        },
      },
    );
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
  const preferredOrder = ["save", "edit", "unpost", "print", "reopen"];
  for (const id of preferredOrder) {
    const match = acts.find((a) => a.id === id);
    if (match) return match;
  }
  return acts[0] ?? null;
});

const menuActions = computed(() =>
  availableActions.value.filter((a) => a.id !== primaryAction.value?.id),
);

async function save() {
  if (isNew.value) {
    // Create sends the full document — no baseline to diff against yet.
    const payload: PurchaseOrderPayload = {
      ...(form as Omit<PurchaseOrderPayload, "items">),
      items: docForm.mappedItems() as PurchaseOrderPayload["items"],
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/purchase-orders/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<PurchaseOrderPayload>,
    });
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    docForm.endEdit();
  }
}
</script>
