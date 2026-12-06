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
      title="Cancel Credit Note"
      description="This zeroes the total and cannot be undone."
      confirm-label="Cancel Credit Note"
      @confirm="cancelCN">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        maxlength="30"
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Credit Note"
      description="Reverts this credit note to an open draft."
      confirm-label="Unpost"
      @confirm="unpostCN">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        maxlength="100"
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showDeleteModal"
      title="Delete Credit Note"
      description="This permanently deletes the draft. This cannot be undone."
      confirm-label="Delete"
      @confirm="deleteCN" />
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
  CreditNote,
  CreditNoteItemPayload,
  CreditNotePayload,
} from "~/composables/api/types/credit-note";

const doc = inject<Ref<CreditNote | undefined>>("doc")!;
const form = inject<Partial<CreditNote>>("form")!;
const lineItems = inject<Ref<CreditNoteItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const { $api } = useNuxtApp();
const queryClient = useQueryClient();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost } = useCreditNoteMutations();
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

function printCN() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/credit-notes/${route.params.id}`, "_blank");
}

async function postCN() {
  await post(route.params.id as string);
}

// Legacy "print = post": finalize the draft, then stream the PDF.
async function postPrintCN() {
  await post(route.params.id as string);
  printCN();
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelCN() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostCN() {
  await unpost({ id: route.params.id as string, reason: unpostReason.value });
  showUnpostModal.value = false;
  unpostReason.value = "";
}

const showDeleteModal = ref(false);
async function deleteCN() {
  await $api(`/credit-notes/${route.params.id}`, { method: "DELETE" });
  queryClient.invalidateQueries({ queryKey: ["crud", "credit-notes"] });
  showDeleteModal.value = false;
  navigateTo("/accounting/credit-notes");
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
        label: isNew.value ? "Create Credit Note" : "Save",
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
      { id: "post", label: "Post", action: postCN },
      { id: "post-print", label: "Post & Print", icon: PhPrinter, action: postPrintCN },
      {
        id: "cancel",
        label: "Cancel Credit Note",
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
      { id: "print", label: "Print", icon: PhPrinter, action: printCN },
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

useCommands(
  computed(() => {
    if (isNew.value) return [];
    const status = doc.value?.doc_status_name;
    if (!status) return [];
    const cmds = [];
    if (status === "OPEN") {
      cmds.push(
        { id: "cn-post", name: "Post Credit Note", group: "Credit Note", shortcut: "a o", action: postCN },
        {
          id: "cn-cancel",
          name: "Cancel Credit Note",
          group: "Credit Note",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED") {
      cmds.push(
        { id: "cn-print", name: "Print Credit Note", group: "Credit Note", shortcut: "a p", action: printCN },
        {
          id: "cn-unpost",
          name: "Unpost Credit Note",
          group: "Credit Note",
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
  if (isNew.value) {
    // Create sends the full document — no baseline to diff against yet.
    const payload: CreditNotePayload = {
      credit_date: form.credit_date ?? null,
      doc_date: form.doc_date ?? null,
      customer_code: form.customer_code ?? null,
      site_code: form.site_code ?? null,
      principal_code: form.principal_code ?? null,
      program_code: form.program_code ?? null,
      prepared_by: form.prepared_by ?? null,
      title_1: form.title_1 ?? null,
      title_2: form.title_2 ?? null,
      title_3: form.title_3 ?? null,
      title_4: form.title_4 ?? null,
      items: docForm.mappedItems() as CreditNotePayload["items"],
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/accounting/credit-notes/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<CreditNotePayload>,
    });
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
