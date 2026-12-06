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

    <UIButton
      v-else-if="menuActions.length === 1"
      :variant="menuActions[0]!.variant"
      @click="menuActions[0]!.action()">
      <template v-if="menuActions[0]!.icon" #prepend>
        <component :is="menuActions[0]!.icon" weight="bold" />
      </template>
      {{ menuActions[0]!.label }}
    </UIButton>

    <UIModal
      v-model:open="showCancelModal"
      title="Cancel Sales Invoice"
      description="This action cannot be undone."
      confirm-label="Cancel Sales Invoice"
      @confirm="cancelSI">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>

    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Sales Invoice"
      description="Reverts this invoice to PENDING — re-adds the stock it sold, removes its item-ledger rows and AR ledger entry. Blocked once any collection is recorded."
      confirm-label="Unpost"
      @confirm="unpostSI">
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
import { PhFloppyDisk, PhPlus, PhDotsThree, PhPencilSimple, PhPrinter, PhTrash } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type {
  SalesInvoice,
  SalesInvoiceItemPayload,
  SalesInvoicePayload,
} from "~/composables/api/types/sales-invoice";

const doc = inject<Ref<SalesInvoice | undefined>>("doc")!;
const form = inject<Partial<SalesInvoice>>("form")!;
const lineItems = inject<Ref<SalesInvoiceItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost, remove } = useSalesInvoiceMutations();
const confirm = useConfirm();

async function deleteSI() {
  const ok = await confirm({
    title: "Delete Sales Invoice",
    description: "Delete this sales invoice? This cannot be undone.",
    confirmLabel: "Delete",
    action: () => remove(route.params.id as string),
    feedbackToast: "Deleting sales invoice...",
  });
  if (ok) navigateTo("/transactions/sales-invoices");
}
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "PENDING");
const { isEditing } = docForm;

// A cash sale posts as PAID immediately; any collection blocks reversal. Hide
// unpost in those cases — the server enforces the same guard with a 422.
const canUnpost = computed(() => {
  const d = doc.value;
  if (!d || d.doc_status_name !== "POSTED") return false;
  return !(Number(d.pay_amount ?? 0) > 0 || d.pay_status_name === "PAID");
});

function printSI() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/sales-invoices/${route.params.id}`, "_blank");
}

async function postSI() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Post Sales Invoice",
    description: `Post sales invoice #${docNo}? This assigns the official SI number, decrements inventory and creates AR entries for credit sales.`,
    confirmLabel: "Post Invoice",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting sales invoice...",
  });
}

const showCancelModal = ref(false);
const cancelReason = ref("");

async function cancelSI() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");

async function unpostSI() {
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
        label: isNew.value ? "Create Sales Invoice" : "Save",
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

  if (status === "PENDING") {
    acts.push(
      { id: "post", label: "Post Invoice", action: postSI },
      {
        id: "cancel",
        label: "Cancel Sales Invoice",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
      { id: "delete", label: "Delete", variant: "destructive", icon: PhTrash, action: deleteSI },
    );
  }

  if (status === "POSTED") {
    acts.push({ id: "print", label: "Print", icon: PhPrinter, action: printSI });
    if (canUnpost.value) {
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
    if (status === "PENDING") {
      cmds.push(
        {
          id: "si-post",
          name: "Post Sales Invoice",
          group: "Sales Invoice",
          shortcut: "a o",
          action: postSI,
        },
        {
          id: "si-cancel",
          name: "Cancel Sales Invoice",
          group: "Sales Invoice",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED") {
      cmds.push({
        id: "si-print",
        name: "Print Sales Invoice",
        group: "Sales Invoice",
        shortcut: "a p",
        action: printSI,
      });
      if (canUnpost.value) {
        cmds.push({
          id: "si-unpost",
          name: "Unpost Sales Invoice",
          group: "Sales Invoice",
          shortcut: "a u",
          action: () => {
            showUnpostModal.value = true;
          },
        });
      }
    }
    return cmds;
  }),
);

async function save() {
  if (isNew.value) {
    // Create sends the full document — no baseline to diff against yet.
    const payload: SalesInvoicePayload = {
      ...(form as Omit<SalesInvoicePayload, "items">),
      items: docForm.mappedItems() as SalesInvoicePayload["items"],
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/sales-invoices/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<SalesInvoicePayload>,
    });
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
