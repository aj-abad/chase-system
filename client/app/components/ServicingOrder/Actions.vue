<template>
  <div class="flex gap-2">
    <UIButton v-if="primaryAction" :variant="primaryAction.variant" @click="primaryAction.action()">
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
            v-for="a in menuActions"
            :key="a.id"
            :class="[
              'flex items-center gap-2 rounded-md px-2 py-1.5 text-sm cursor-pointer outline-none data-highlighted:bg-zinc-100',
              a.variant === 'destructive' ? 'text-red-800 data-highlighted:bg-rose-50' : '',
            ]"
            @select="a.action()">
            <component :is="a.icon" v-if="a.icon" weight="bold" class="size-4" />
            {{ a.label }}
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
      title="Cancel Servicing Order"
      description="This action cannot be undone."
      confirm-label="Cancel Order"
      @confirm="cancelSo">
      <UIInput v-model="cancelReason" label="Reason for cancellation" placeholder="Enter reason..." class="text-sm" />
    </UIModal>

    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Servicing Order"
      description="Reverts this order from POSTED back to RELEASED so it can be corrected and posted again."
      confirm-label="Unpost"
      @confirm="unpostSo">
      <UIInput v-model="unpostReason" label="Reason for unposting" placeholder="Enter reason..." class="text-sm" />
    </UIModal>

    <UIModal
      v-model:open="showPicklistModal"
      title="Print Pick List"
      description="Prints the picker, lead picker and admin copies on one roll."
      confirm-label="Print"
      @confirm="printPicklist">
      <div class="space-y-3">
        <UIInput v-model="picklistPicker" label="Picker" placeholder="Who is picking this?" class="text-sm" />
        <UIInput v-model="picklistRemarks" label="Remarks" placeholder="Optional note for the floor" class="text-sm" />
      </div>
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
  ServicingOrder,
  ServicingOrderPayload,
} from "~/composables/api/types/servicing-order";

const doc = inject<Ref<ServicingOrder | undefined>>("doc")!;
const form = inject<Partial<ServicingOrderPayload>>("form")!;
const lineItems = inject<Ref<Record<string, any>[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

/** Mirrors ServicingOrderController::DELETABLE_STATUSES. */
const DELETABLE_STATUSES = ["SCAN_STAGED", "COMPLETING", "LOADING"];

/** A pick sheet needs a priced count, so not before LOADING. */
const PICKABLE_STATUSES = ["LOADING", "RELEASED", "POSTED"];

const route = useRoute();
const isNew = computed(() => route.params.id === "new");
const status = computed(() => doc.value?.doc_status_name);
const payStatus = computed(() => doc.value?.pay_status_name);
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || status.value === "LOADING");
const { isEditing } = docForm;

const { create, update, release, post, claim, cancel, unpost, remove } =
  useServicingOrderMutations();
const confirm = useConfirm();

function buildPayload(): ServicingOrderPayload {
  return {
    dm_date: form.dm_date!,
    supplier_code: form.supplier_code!,
    customer_code: form.customer_code!,
    location: form.location ?? "STOCKROOM",
    doc_type: form.doc_type ?? "DEBIT MEMO",
    price_level: form.price_level ?? null,
    ref_no: form.ref_no ?? null,
    remarks: form.remarks ?? null,
    picker: form.picker ?? null,
    lines: lineItems.value.map((l) => ({
      id: l.id,
      item_code: l.item_code,
      qty: Number(l.qty) || 0,
      uom: l.uom,
      price: Number(l.price) || 0,
      svc_code: Number(l.svc_code) || 0,
      svc_percentage: Number(l.svc_percentage) || 0,
      svc_flat_amount: Number(l.svc_flat_amount) || 0,
      discount_1: Number(l.discount_1) || 0,
      discount_2: Number(l.discount_2) || 0,
      discount_3: Number(l.discount_3) || 0,
      discount_4: Number(l.discount_4) || 0,
      discount_5: Number(l.discount_5) || 0,
      discount_additional: Number(l.discount_additional) || 0,
      // Empty strings would fail the server's max:20 / date rules as ''; send null.
      serial_no: l.serial_no || null,
      lot_no: l.lot_no || null,
      expiry: l.expiry || null,
    })),
  };
}

async function save() {
  if (isNew.value) {
    const res = await create(buildPayload());
    docForm.endEdit();
    navigateTo(`/transactions/servicing-orders/${res.order.id}`);
  } else {
    // Update sends the changed header fields + baseline (so the server can
    // field-merge concurrent header edits and 409 only on a real same-field
    // collision) plus the full `lines` set, which the server full-replaces as
    // before — line edits are not field-merged.
    const updated = await update({
      id: route.params.id as string,
      payload: { ...docForm.buildPatch(), lines: buildPayload().lines } as Partial<ServicingOrderPayload>,
    });
    docForm.captureBaseline((updated as { order?: { updated_at?: string | null } })?.order ?? null);
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}

async function releaseSo() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Release Servicing Order",
    description: `Release order #${docNo}? Goods go to the customer; the service charge is earned and the goods value becomes owed to the supplier.`,
    confirmLabel: "Release",
    action: () => release(route.params.id as string),
    feedbackToast: "Releasing...",
  });
}

async function postSo() {
  await confirm({
    title: "Post Servicing Order",
    description: `Finalize order #${doc.value?.id ?? route.params.id}?`,
    confirmLabel: "Post",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting...",
  });
}

async function claimSo() {
  await confirm({
    title: "Mark Claimed",
    description: "Confirm the supplier has collected their proceeds (goods value)?",
    confirmLabel: "Mark Claimed",
    action: () => claim(route.params.id as string),
    feedbackToast: "Updating...",
  });
}

function printSo() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/servicing-orders/${route.params.id}`, "_blank");
}

const showPicklistModal = ref(false);
const picklistPicker = ref("");
const picklistRemarks = ref("");

function openPicklistModal() {
  // Seed from the document so a reprint keeps what was actually picked.
  picklistPicker.value = doc.value?.picker ?? "";
  picklistRemarks.value = doc.value?.remarks ?? "";
  showPicklistModal.value = true;
}

function printPicklist() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  const qs = new URLSearchParams();
  if (picklistPicker.value) qs.set("picker", picklistPicker.value);
  if (picklistRemarks.value) qs.set("remarks", picklistRemarks.value);
  const query = qs.toString();
  window.open(
    `${backendUrl}/print/servicing-orders/${route.params.id}/picklist${query ? `?${query}` : ""}`,
    "_blank",
  );
  showPicklistModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostSo() {
  await unpost({ id: route.params.id as string, reason: unpostReason.value });
  showUnpostModal.value = false;
  unpostReason.value = "";
}

async function deleteSo() {
  const ok = await confirm({
    title: "Delete Servicing Order",
    description: "Delete this draft servicing order? This cannot be undone.",
    confirmLabel: "Delete",
    action: () => remove(route.params.id as string),
    feedbackToast: "Deleting servicing order...",
  });
  if (ok) navigateTo("/transactions/servicing-orders");
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelSo() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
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
        label: isNew.value ? "Create Order" : "Save",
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

  const acts: AvailableAction[] = [];

  if (!isNew.value && status.value === "LOADING") {
    acts.push(
      { id: "release", label: "Release", action: releaseSo },
      {
        id: "cancel",
        label: "Cancel Order",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  if (status.value === "RELEASED") {
    acts.push({ id: "post", label: "Post", action: postSo });
  }

  // Unpost is offered only while the supplier has not claimed — a claimed
  // order has been billed, and the server refuses it for the same reason.
  if (status.value === "POSTED" && payStatus.value !== "CLAIMED") {
    acts.push({
      id: "unpost",
      label: "Unpost",
      action: () => {
        showUnpostModal.value = true;
      },
    });
  }

  // The pick sheet exists once the count has been priced; before that there is
  // nothing to pick against.
  if (!isNew.value && PICKABLE_STATUSES.includes(status.value ?? "")) {
    acts.push({ id: "print-picklist", label: "Print Pick List", action: openPicklistModal });
  }

  if ((status.value === "RELEASED" || status.value === "POSTED") && payStatus.value === "UNCLAIMED") {
    acts.push({ id: "claim", label: "Mark Claimed", action: claimSo });
  }

  if (!isNew.value && status.value === "POSTED") {
    acts.push({ id: "print", label: "Print", action: printSo });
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

  // Delete is for abandoned drafts only; anything the floor has seen is
  // cancelled instead, which keeps the record.
  if (!isNew.value && DELETABLE_STATUSES.includes(status.value ?? "")) {
    acts.push({
      id: "delete",
      label: "Delete",
      variant: "destructive",
      icon: PhTrash,
      action: deleteSo,
    });
  }

  return acts;
});

const primaryAction = computed<AvailableAction | null>(() => {
  const acts = availableActions.value;
  const preferredOrder = ["save", "edit", "post", "claim", "print", "print-picklist"];
  for (const id of preferredOrder) {
    const match = acts.find((a) => a.id === id);
    if (match) return match;
  }
  return acts[0] ?? null;
});

const menuActions = computed(() =>
  availableActions.value.filter((a) => a.id !== primaryAction.value?.id),
);
</script>
