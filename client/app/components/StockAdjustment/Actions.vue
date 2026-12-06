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
      title="Cancel Stock Adjustment"
      description="This action cannot be undone."
      confirm-label="Cancel Adjustment"
      @confirm="cancelSa">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Stock Adjustment"
      description="Reverts this stock adjustment to OPEN and backs out the per-line stock changes it applied."
      confirm-label="Unpost"
      @confirm="unpostSa">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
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
  StockAdjustmentItemPayload,
  StockAdjustmentPayload,
} from "~/composables/api/types/stock-adjustment";

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<StockAdjustmentPayload>>("form")!;
const lineItems = inject<Ref<StockAdjustmentItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { create, update, post, cancel, unpost, remove } = useStockAdjustmentMutations();
const confirm = useConfirm();

async function deleteSa() {
  const ok = await confirm({
    title: "Delete Stock Adjustment",
    description: "Delete this stock adjustment? This cannot be undone.",
    confirmLabel: "Delete",
    action: () => remove(route.params.id as string),
    feedbackToast: "Deleting stock adjustment...",
  });
  if (ok) navigateTo("/transactions/stock-adjustments");
}
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

function printSa() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/stock-adjustments/${route.params.id}`, "_blank");
}

async function postSa() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Post Stock Adjustment",
    description: `Confirm posting stock adjustment #${docNo}? This applies the per-line stock changes.`,
    confirmLabel: "Post",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting stock adjustment...",
  });
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelSa() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostSa() {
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
        label: isNew.value ? "Create Stock Adjustment" : "Save",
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
      { id: "post", label: "Post", action: postSa },
      {
        id: "cancel",
        label: "Cancel Stock Adjustment",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
      { id: "delete", label: "Delete", variant: "destructive", icon: PhTrash, action: deleteSa },
    );
  }

  if (status === "POSTED" || status === "PRINTED") {
    acts.push(
      { id: "print", label: status === "PRINTED" ? "Reprint" : "Print", action: printSa },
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

async function save() {
  if (isNew.value) {
    // Create sends the full document — no baseline to diff against yet.
    const payload: StockAdjustmentPayload = {
      ...(form as Omit<StockAdjustmentPayload, "items">),
      items: docForm.mappedItems() as StockAdjustmentPayload["items"],
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/stock-adjustments/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<StockAdjustmentPayload>,
    });
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    docForm.endEdit();
  }
}
</script>
