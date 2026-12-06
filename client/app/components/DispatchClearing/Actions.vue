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
          class="z-50 min-w-44 rounded-lg border border-black/10 bg-white p-1 shadow-lg">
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
      title="Cancel Dispatch Clearing"
      description="This action cannot be undone."
      confirm-label="Cancel Clearing"
      @confirm="cancelClearing">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>

    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Dispatch Clearing"
      description="Reverts this clearing to OPEN and reverses the WRR dispatch tag and any A/R surrender."
      confirm-label="Unpost"
      @confirm="unpostClearing">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>

    <UIModal
      v-model:open="showSurrenderModal"
      title="Surrender A/R Invoices"
      description="Hands the unpaid invoices on this clearing to the A/R collection queue."
      confirm-label="Surrender"
      @confirm="surrenderClearing">
      <UISearchableSelect
        label="A/R Code"
        v-model="arCode"
        :options="arCodeOptions"
        placeholder="Select A/R code..." />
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
import { PhFloppyDisk, PhPlus, PhDotsThree, PhHandCoins, PhPencilSimple, PhPrinter } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type {
  DispatchClearing,
  DispatchClearingPayload,
} from "~/composables/api/types/dispatch-clearing";

const doc = inject<Ref<DispatchClearing | undefined>>("doc")!;
const form = inject<Partial<DispatchClearingPayload>>("form")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost, surrender, unsurrender } =
  useDispatchClearingMutations();
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.status === "OPEN");
const { isEditing } = docForm;

// A/R code picker (small lookup — code is both value and label).
const { records: arCodeRows } = useLookup("ar-codes", undefined, { perPage: 200 });
const arCodeOptions = computed(() =>
  arCodeRows.value
    .map((c: any) => ({ value: c.code, label: c.code }))
    .filter((o: any) => o.value),
);

function printSummary() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/dispatch-clearings/${route.params.id}`, "_blank");
}

async function postClearing() {
  await post(route.params.id as string);
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelClearing() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostClearing() {
  await unpost({ id: route.params.id as string, reason: unpostReason.value });
  showUnpostModal.value = false;
  unpostReason.value = "";
}

const showSurrenderModal = ref(false);
const arCode = ref<string>("");
async function surrenderClearing() {
  if (!arCode.value) return;
  await surrender({ id: route.params.id as string, arCode: arCode.value });
  showSurrenderModal.value = false;
}

async function unsurrenderClearing() {
  await unsurrender(route.params.id as string);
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
        label: isNew.value ? "Create Clearing" : "Save",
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

  const status = doc.value?.status;
  const acts: AvailableAction[] = [];

  if (status === "OPEN") {
    acts.push(
      { id: "post", label: "Post", action: postClearing },
      {
        id: "cancel",
        label: "Cancel Clearing",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  if (status === "POSTED") {
    const hasAr = Number(doc.value?.amount_ar ?? 0) > 0;
    if (hasAr && !doc.value?.is_surrendered) {
      acts.push({
        id: "surrender",
        label: "Surrender A/R",
        icon: PhHandCoins,
        action: () => {
          showSurrenderModal.value = true;
        },
      });
    }
    if (doc.value?.is_surrendered) {
      acts.push({
        id: "unsurrender",
        label: "Un-surrender A/R",
        action: unsurrenderClearing,
      });
    }
    acts.push({
      id: "unpost",
      label: "Unpost",
      variant: "destructive",
      action: () => {
        showUnpostModal.value = true;
      },
    });
  }

  // The DISPATCH CLEARING SUMMARY: legacy printed on save, so an OPEN
  // clearing prints too; only a cancelled one does not.
  if (status && status !== "CANCELLED" && !isNew.value) {
    acts.push({ id: "print", label: "Print Summary", icon: PhPrinter, action: printSummary });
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
  // Priority: save/edit → surrender (POSTED w/ pending AR) → unpost.
  const acts = availableActions.value;
  const preferredOrder = ["save", "edit", "surrender", "unpost"];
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
    const status = doc.value?.status;
    if (!status) return [];
    const cmds = [];
    if (status === "OPEN") {
      cmds.push(
        {
          id: "dc-post",
          name: "Post Dispatch Clearing",
          group: "Dispatch Clearing",
          shortcut: "a o",
          action: postClearing,
        },
        {
          id: "dc-cancel",
          name: "Cancel Dispatch Clearing",
          group: "Dispatch Clearing",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED") {
      cmds.push({
        id: "dc-unpost",
        name: "Unpost Dispatch Clearing",
        group: "Dispatch Clearing",
        shortcut: "a u",
        action: () => {
          showUnpostModal.value = true;
        },
      });
      if (Number(doc.value?.amount_ar ?? 0) > 0 && !doc.value?.is_surrendered) {
        cmds.push({
          id: "dc-surrender",
          name: "Surrender A/R Invoices",
          group: "Dispatch Clearing",
          shortcut: "a s",
          action: () => {
            showSurrenderModal.value = true;
          },
        });
      }
      if (doc.value?.is_surrendered) {
        cmds.push({
          id: "dc-unsurrender",
          name: "Un-surrender A/R Invoices",
          group: "Dispatch Clearing",
          shortcut: "a r",
          action: unsurrenderClearing,
        });
      }
    }
    return cmds;
  }),
);

async function save() {
  if (isNew.value) {
    const payload = { ...form } as DispatchClearingPayload;
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/dispatch-clearing/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<DispatchClearingPayload>,
    });
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
