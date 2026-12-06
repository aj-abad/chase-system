<template>
  <div class="flex gap-2">
    <UIButton
      v-if="primaryAction"
      :variant="primaryAction.variant"
      :disabled="primaryAction.disabled"
      @click="primaryAction.action()">
      <template v-if="primaryAction.icon" #prepend>
        <component :is="primaryAction.icon" weight="bold" />
      </template>
      {{ primaryAction.label }}
    </UIButton>

    <template v-if="menuActions.length === 1">
      <UIButton
        :variant="menuActions[0]!.variant"
        :disabled="menuActions[0]!.disabled"
        @click="menuActions[0]!.action()">
        <template v-if="menuActions[0]!.icon" #prepend>
          <component :is="menuActions[0]!.icon" weight="bold" />
        </template>
        {{ menuActions[0]!.label }}
      </UIButton>
    </template>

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
            :disabled="action.disabled"
            :class="[
              'flex items-center gap-2 rounded-md px-2 py-1.5 text-sm cursor-pointer outline-none data-highlighted:bg-zinc-100 data-disabled:opacity-40 data-disabled:cursor-not-allowed',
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
      title="Cancel Voucher"
      description="If posted, this writes a reversing journal and zeroes the amount. This cannot be undone."
      confirm-label="Cancel Voucher"
      @confirm="cancelVoucher">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        maxlength="30"
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Voucher"
      description="Reverts to OPEN and writes a reversing GL journal."
      confirm-label="Unpost"
      @confirm="unpostVoucher">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        maxlength="100"
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showDeleteModal"
      title="Delete Voucher"
      description="This permanently deletes the draft. This cannot be undone."
      confirm-label="Delete"
      @confirm="deleteVoucher" />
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
import { PhFloppyDisk, PhPlus, PhDotsThree, PhPrinter, PhPencilSimple } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type {
  Voucher,
  VoucherAccountPayload,
  VoucherInvoiceLinePayload,
  VoucherNatureLinePayload,
  VoucherPayload,
} from "~/composables/api/types/voucher";

const doc = inject<Ref<Voucher | undefined>>("doc")!;
const form = inject<Partial<Voucher>>("form")!;
const accounts = inject<Ref<VoucherAccountPayload[]>>("accounts")!;
const deductions = inject<Ref<VoucherNatureLinePayload[]>>("deductions")!;
const adjustments = inject<Ref<VoucherNatureLinePayload[]>>("adjustments")!;
const invoices = inject<Ref<VoucherInvoiceLinePayload[]>>("invoices")!;
// Voucher predates `useDocumentForm`; the page provides a matching edit-gate shim.
const docForm = inject("docForm") as {
  isEditing: Ref<boolean>;
  beginEdit: () => void;
  cancelEdit: () => void;
  endEdit: () => void;
};

const route = useRoute();
const { $api } = useNuxtApp();
const queryClient = useQueryClient();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost } = useVoucherMutations();
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

// Mirror the backend post guard: debits must equal credits and both > 0.
const round2 = (n: number) => Math.round(n * 100) / 100;
const totalDebit = computed(() =>
  round2(accounts.value.reduce((s, l) => s + (Number(l.debit) || 0), 0)),
);
const totalCredit = computed(() =>
  round2(accounts.value.reduce((s, l) => s + (Number(l.credit) || 0), 0)),
);
const isBalanced = computed(
  () => totalDebit.value > 0 && totalDebit.value === totalCredit.value,
);

function printVoucher() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/vouchers/${route.params.id}`, "_blank");
}

async function postVoucher() {
  if (!isBalanced.value) return;
  await post(route.params.id as string);
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelVoucher() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostVoucher() {
  await unpost({ id: route.params.id as string, reason: unpostReason.value });
  showUnpostModal.value = false;
  unpostReason.value = "";
}

const showDeleteModal = ref(false);
async function deleteVoucher() {
  await $api(`/vouchers/${route.params.id}`, { method: "DELETE" });
  queryClient.invalidateQueries({ queryKey: ["crud", "vouchers"] });
  showDeleteModal.value = false;
  navigateTo("/accounting/vouchers");
}

type AvailableAction = {
  id: string;
  label: string;
  variant?: "primary" | "secondary" | "destructive";
  icon?: Component;
  disabled?: boolean;
  action: () => void | Promise<void>;
};

const availableActions = computed<AvailableAction[]>(() => {
  // Edit mode: only Save + Cancel — lifecycle actions are hidden until the user
  // commits or discards their changes.
  if (isEditing.value) {
    return [
      {
        id: "save",
        label: isNew.value ? "Create Voucher" : "Save",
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

  const status = doc.value?.doc_status_name;
  const acts: AvailableAction[] = [];

  if (status === "OPEN") {
    acts.push(
      {
        id: "post",
        label: isBalanced.value ? "Post" : "Post (out of balance)",
        disabled: !isBalanced.value,
        action: postVoucher,
      },
      {
        id: "cancel",
        label: "Cancel Voucher",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
      {
        id: "delete",
        label: "Delete",
        variant: "destructive",
        action: () => {
          showDeleteModal.value = true;
        },
      },
    );
  }

  if (status === "POSTED") {
    acts.push(
      { id: "print", label: "Print", icon: PhPrinter, action: printVoucher },
      {
        id: "unpost",
        label: "Unpost",
        variant: "destructive",
        action: () => {
          showUnpostModal.value = true;
        },
      },
      {
        id: "cancel",
        label: "Cancel Voucher",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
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

useCommands(
  computed(() => {
    if (isNew.value) return [];
    const status = doc.value?.doc_status_name;
    if (!status) return [];
    const cmds = [];
    if (status === "OPEN") {
      cmds.push(
        { id: "v-post", name: "Post Voucher", group: "Voucher", shortcut: "a o", action: postVoucher },
        {
          id: "v-cancel",
          name: "Cancel Voucher",
          group: "Voucher",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED") {
      cmds.push(
        { id: "v-print", name: "Print Voucher", group: "Voucher", shortcut: "a p", action: printVoucher },
        {
          id: "v-unpost",
          name: "Unpost Voucher",
          group: "Voucher",
          shortcut: "a u",
          action: () => {
            showUnpostModal.value = true;
          },
        },
      );
    }
    return cmds;
  }),
);

async function save() {
  const payload: VoucherPayload = {
    date: form.date ?? null,
    vendor_id: form.vendor_id ?? null,
    voucher_type: form.voucher_type ?? null,
    pay_to: form.pay_to ?? null,
    address: form.address ?? null,
    particulars: form.particulars ?? null,
    particulars_ext: form.particulars_ext ?? null,
    invoice_no: form.invoice_no ?? null,
    po_no: form.po_no ?? null,
    is_expense: form.is_expense ?? "N",
    has_ewt: form.has_ewt ?? "N",
    check_bank: form.check_bank ?? null,
    check_no: form.check_no ?? null,
    check_date: form.check_date ?? null,
    prepared_by: form.prepared_by ?? null,
    checked_by: form.checked_by ?? null,
    approved_by: form.approved_by ?? null,
    received_by: form.received_by ?? null,
    project_id: form.project_id ?? null,
    project_name: form.project_name ?? null,
    invoice_amount: Number(form.invoice_amount) || 0,
    accounts: accounts.value.map((l) => ({
      id: l.id,
      account_code: l.account_code,
      particulars: l.particulars ?? "",
      debit: Number(l.debit) || 0,
      credit: Number(l.credit) || 0,
      remarks: l.remarks ?? "",
    })),
    deductions: deductions.value.map((l) => ({
      id: l.id,
      nature_id: l.nature_id,
      entry_ref: l.entry_ref ?? "",
      remarks: l.remarks ?? "",
      amount: Number(l.amount) || 0,
    })),
    adjustments: adjustments.value.map((l) => ({
      id: l.id,
      nature_id: l.nature_id,
      entry_ref: l.entry_ref ?? "",
      remarks: l.remarks ?? "",
      amount: Number(l.amount) || 0,
    })),
    invoices: invoices.value.map((l) => ({
      id: l.id,
      invoice_no: l.invoice_no ?? "",
      invoice_date: l.invoice_date ?? null,
      due_date: l.due_date ?? null,
      amount: Number(l.amount) || 0,
      net_amount: Number(l.net_amount) || 0,
      is_ewt: l.is_ewt ?? "N",
      is_manual: l.is_manual ?? "N",
      ewt_amount: Number(l.ewt_amount) || 0,
    })),
  };
  if (isNew.value) {
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/accounting/vouchers/${created.id}`);
  } else {
    await update({ id: route.params.id as string, payload });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
