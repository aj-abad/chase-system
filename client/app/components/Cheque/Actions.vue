<template>
  <div class="flex gap-2">
    <UIButton v-if="primaryAction" :variant="primaryAction.variant" @click="primaryAction.action()">
      <template v-if="primaryAction.icon" #prepend>
        <component :is="primaryAction.icon" weight="bold" />
      </template>
      {{ primaryAction.label }}
    </UIButton>

    <template v-if="menuActions.length === 1">
      <UIButton :variant="menuActions[0]!.variant" @click="menuActions[0]!.action()">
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
      title="Cancel Cheque"
      description="This action cannot be undone."
      confirm-label="Cancel Cheque"
      @confirm="cancelCheque">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Cheque"
      description="Reverts this cheque to OPEN."
      confirm-label="Unpost"
      @confirm="unpostCheque">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>

    <UIModal
      v-model:open="showDepositModal"
      title="Deposit Cheque"
      description="Record the depository account this cheque was deposited to."
      confirm-label="Deposit"
      @confirm="depositCheque">
      <div class="space-y-3">
        <UIInput v-model="depositAccount" label="Depository account" placeholder="e.g. BDO-001" class="text-sm" />
        <UIDatePicker v-model="depositDate" label="Deposited date" hint="Defaults to today" />
      </div>
    </UIModal>

    <UIModal
      v-model:open="showClearModal"
      title="Clear Cheque"
      description="Clearing applies this cheque to its invoices — it reduces their AR balance. This cannot be undone (use Bounce to reverse)."
      confirm-label="Clear"
      @confirm="clearCheque">
      <UIDatePicker v-model="clearedDate" label="Cleared date" hint="Defaults to today" />
    </UIModal>

    <UIModal
      v-model:open="showBounceModal"
      title="Bounce Cheque"
      description="Marks the cheque as bounced. If it had cleared, its AR effect is reversed."
      confirm-label="Bounce Cheque"
      @confirm="bounceCheque">
      <div class="space-y-3">
        <UIInput v-model="bounceReason" label="Bounce reason" placeholder="e.g. DAIF / account closed" class="text-sm" />
        <UIDatePicker v-model="bouncedDate" label="Bounced date" hint="Defaults to today" />
      </div>
    </UIModal>

    <UIModal
      v-model:open="showReplaceModal"
      title="Replace Bounced Cheque"
      description="Records a fresh cheque for this bounced one (same customer, amount and invoice applications) and links them."
      confirm-label="Create Replacement"
      @confirm="replaceCheque">
      <div class="space-y-3">
        <UIInput v-model="replaceForm.cheque_no" label="New cheque no." placeholder="Cheque number" class="text-sm" />
        <UIInput v-model="replaceForm.bank" label="Bank" placeholder="Bank" class="text-sm" />
        <div class="grid grid-cols-2 gap-3">
          <UIDatePicker v-model="replaceForm.cheque_date" label="Cheque date" />
          <UIDatePicker v-model="replaceForm.maturity_date" label="Maturity date" hint="Blank = current-dated" />
        </div>
        <UINumberInput v-model="replaceForm.amount" label="Amount" :min="0">
          <template #prepend>₱</template>
        </UINumberInput>
      </div>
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
import { PhFloppyDisk, PhPlus, PhDotsThree, PhBank, PhCheckCircle, PhXCircle, PhPrinter, PhArrowsClockwise, PhPencilSimple } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type { Cheque, ChequePayload } from "~/composables/api/types/cheque";

const doc = inject<Ref<Cheque | undefined>>("doc")!;
// Header form + applications live on the page; it exposes a build/rebaseline
// pair so the create path sends the full doc and the update path sends a
// changed-only patch (+ baseline) the server can field-merge.
const chequeForm = inject("chequeForm") as {
  buildBody: (forCreate: boolean) => Record<string, any>;
  rebaseline: (updated: Cheque) => void;
};
// Edit-gate shim from the page (wraps docForm so it also snapshots applications).
const docForm = inject("docForm") as {
  isEditing: Ref<boolean>;
  beginEdit: () => void;
  cancelEdit: () => void;
  endEdit: () => void;
};

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost, deposit, clear, bounce, replace } = useChequeMutations();
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

function printCheque() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/cheques/${route.params.id}`, "_blank");
}

// Clearing lifecycle of the physical cheque (independent of doc workflow).
const clearingStatus = computed(() => doc.value?.status ?? null);

async function postCheque() {
  await post(route.params.id as string);
}

const showDepositModal = ref(false);
const depositAccount = ref("");
const depositDate = ref<string | null>(null);
async function depositCheque() {
  await deposit({
    id: route.params.id as string,
    depository_account: depositAccount.value,
    deposited_date: depositDate.value,
  });
  showDepositModal.value = false;
  depositAccount.value = "";
}

const showClearModal = ref(false);
const clearedDate = ref<string | null>(null);
async function clearCheque() {
  await clear({ id: route.params.id as string, cleared_date: clearedDate.value });
  showClearModal.value = false;
}

const showBounceModal = ref(false);
const bounceReason = ref("");
const bouncedDate = ref<string | null>(null);
async function bounceCheque() {
  await bounce({
    id: route.params.id as string,
    bounce_reason: bounceReason.value,
    bounced_date: bouncedDate.value,
  });
  showBounceModal.value = false;
  bounceReason.value = "";
}

const showReplaceModal = ref(false);
const replaceForm = ref({
  cheque_no: "",
  bank: "",
  cheque_date: new Date().toISOString().slice(0, 10),
  maturity_date: null as string | null,
  amount: 0,
});
function openReplace() {
  const d = doc.value;
  replaceForm.value = {
    cheque_no: "",
    bank: d?.bank ?? "",
    cheque_date: new Date().toISOString().slice(0, 10),
    maturity_date: null,
    amount: Number(d?.amount ?? 0),
  };
  showReplaceModal.value = true;
}
async function replaceCheque() {
  const d = doc.value;
  // The replacement inherits the bounced cheque's applications + customer; the
  // user supplies the new cheque's identity (number, bank, dates).
  const applications = (d?.applications ?? []).map((a) => ({
    si_number: a.si_number ?? "",
    amount: Number(a.amount) || 0,
  }));
  const created = (await replace({
    id: route.params.id as string,
    payload: {
      cheque_no: replaceForm.value.cheque_no,
      customer_id: d?.customer_id ?? null,
      bank: replaceForm.value.bank,
      cheque_date: replaceForm.value.cheque_date,
      maturity_date: replaceForm.value.maturity_date,
      received_date: replaceForm.value.cheque_date,
      amount: replaceForm.value.amount,
      remarks: null,
      applications,
    },
  })) as Cheque;
  showReplaceModal.value = false;
  if (created?.id) navigateTo(`/account-receivables/cheques/${created.id}`);
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelCheque() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostCheque() {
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
        label: isNew.value ? "Create Cheque" : "Save",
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
      { id: "post", label: "Post", action: postCheque },
      {
        id: "cancel",
        label: "Cancel Cheque",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  if (status === "POSTED") {
    acts.push({ id: "print", label: "Print", icon: PhPrinter, action: printCheque });

    // Clearing lifecycle: ON_HAND -> DEPOSITED -> CLEARED, bounce off any of
    // those, then replace a BOUNCED cheque.
    if (clearingStatus.value === "ON_HAND") {
      acts.push({
        id: "deposit",
        label: "Deposit",
        icon: PhBank,
        action: () => {
          showDepositModal.value = true;
        },
      });
    }
    if (["ON_HAND", "DEPOSITED"].includes(clearingStatus.value ?? "")) {
      acts.push({
        id: "clear",
        label: "Clear",
        icon: PhCheckCircle,
        action: () => {
          showClearModal.value = true;
        },
      });
    }
    if (["ON_HAND", "DEPOSITED", "CLEARED"].includes(clearingStatus.value ?? "")) {
      acts.push({
        id: "bounce",
        label: "Bounce",
        variant: "destructive",
        icon: PhXCircle,
        action: () => {
          showBounceModal.value = true;
        },
      });
    }

    // A bounced cheque can be replaced by a fresh one (links both ways).
    if (clearingStatus.value === "BOUNCED" && !doc.value?.replacement_cheque_id) {
      acts.push({ id: "replace", label: "Replace", icon: PhArrowsClockwise, action: openReplace });
    }

    // Unpost is only possible while the cheque is still on-hand (no AR/bank
    // side-effects to unwind); the server enforces this too.
    if (clearingStatus.value === null || clearingStatus.value === "ON_HAND") {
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
  // Save/Edit lead; otherwise surface the most salient lifecycle action.
  const preferredOrder = ["save", "edit", "deposit", "clear", "replace", "bounce", "unpost", "print"];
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
          id: "cheque-post",
          name: "Post Cheque",
          group: "Cheque",
          shortcut: "a o",
          action: postCheque,
        },
        {
          id: "cheque-cancel",
          name: "Cancel Cheque",
          group: "Cheque",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED") {
      cmds.push({
        id: "cheque-unpost",
        name: "Unpost Cheque",
        group: "Cheque",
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
    const created = await create(chequeForm.buildBody(true) as ChequePayload);
    docForm.endEdit();
    navigateTo(`/account-receivables/cheques/${created.id}`);
  } else {
    // Update sends only changed header fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = (await update({
      id: route.params.id as string,
      payload: chequeForm.buildBody(false),
    })) as Cheque;
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    chequeForm.rebaseline(updated);
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
