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
      title="Cancel Remittance Slip"
      description="This action cannot be undone."
      confirm-label="Cancel RS"
      @confirm="cancelRS">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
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
import { PhFloppyDisk, PhPencilSimple, PhPlus, PhPrinter, PhDotsThree } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type {
  Remittance,
  RemittancePayload,
  RemittanceChequeItemPayload,
} from "~/composables/api/types/remittance";

const doc = inject<Ref<Remittance | undefined>>("doc")!;
const form = inject<Record<string, any>>("form")!;
const lineItems = inject<Ref<RemittanceChequeItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel } = useRemittanceMutations();
const { isEditing } = docForm;
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");

function printRS() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/remittances/${route.params.id}`, "_blank");
}

async function postRS() {
  await post(route.params.id as string);
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelRS() {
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
        label: isNew.value ? "Create Remittance Slip" : "Save",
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
      { id: "post", label: "Post", action: postRS },
      {
        id: "cancel",
        label: "Cancel RS",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  if (status === "POSTED") {
    acts.push({ id: "print", label: "Print", icon: PhPrinter, action: printRS });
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
          id: "rs-post",
          name: "Post Remittance Slip",
          group: "Remittance Slip",
          shortcut: "a o",
          action: postRS,
        },
        {
          id: "rs-cancel",
          name: "Cancel Remittance Slip",
          group: "Remittance Slip",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "OPEN" || status === "POSTED") {
      cmds.push({
        id: "rs-print",
        name: "Print Remittance Slip",
        group: "Remittance Slip",
        shortcut: "a p",
        action: printRS,
      });
    }
    return cmds;
  }),
);

async function save() {
  if (isNew.value) {
    // Create sends the full document (header + cheque items) — no baseline yet.
    const payload: RemittancePayload = {
      ...(form as Omit<RemittancePayload, "items">),
      items: lineItems.value.map((c) => ({
        payment_type: c.payment_type,
        bank: c.bank || null,
        account_no: c.account_no || null,
        account_name: c.account_name || null,
        check_no: c.check_no,
        check_date: c.check_date || null,
        amount: c.amount || 0,
        customer_code: c.customer_code || null,
        company: c.company || null,
      })),
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/cashier/remittances/${created.id}`);
  } else {
    // Update is header-only (cheque items are fixed at create); send just the
    // changed header fields + baseline so the server can field-merge concurrent
    // edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<RemittancePayload>,
    });
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
