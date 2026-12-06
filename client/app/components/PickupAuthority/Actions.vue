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
      title="Cancel Pickup Authority"
      description="This action cannot be undone."
      confirm-label="Cancel Pickup Authority"
      @confirm="cancelPA">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Pickup Authority"
      description="Reverts this pickup authority to OPEN."
      confirm-label="Unpost"
      @confirm="unpostPA">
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
import { PhFloppyDisk, PhPlus, PhDotsThree, PhPencilSimple, PhSealCheck, PhPrinter } from "@phosphor-icons/vue";
import type { Component } from "vue";
import type {
  PickupAuthority,
  PickupAuthorityItemPayload,
  PickupAuthorityPayload,
} from "~/composables/api/types/pickup-authority";

const doc = inject<Ref<PickupAuthority | undefined>>("doc")!;
const form = inject<Partial<PickupAuthority>>("form")!;
const lineItems = inject<Ref<PickupAuthorityItemPayload[]>>("lineItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params["id"] === "new");

const { create, update, post, cancel, unpost, claim } = usePickupAuthorityMutations();
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(() => isNew.value || doc.value?.doc_status_name === "OPEN");
const { isEditing } = docForm;

// Claim is available once posted and while the credit is still UNCLAIMED.
const canClaim = computed(
  () =>
    (doc.value?.doc_status_name === "POSTED" || doc.value?.doc_status_name === "PRINTED") &&
    doc.value?.pay_status_name === "UNCLAIMED",
);

async function postPA() {
  await post(route.params.id as string);
}

async function claimPA() {
  await claim(route.params.id as string);
}

function printPA() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/pickup-authorities/${route.params.id}`, "_blank");
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelPA() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostPA() {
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
        label: isNew.value ? "Create Pickup Authority" : "Save",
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
      { id: "post", label: "Post", action: postPA },
      {
        id: "cancel",
        label: "Cancel Pickup Authority",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  // PRINTED is treated like POSTED — both can be rolled back to OPEN.
  if (status === "POSTED" || status === "PRINTED") {
    acts.push({
      id: "print",
      label: status === "PRINTED" ? "Reprint" : "Print",
      icon: PhPrinter,
      action: printPA,
    });
    if (canClaim.value) {
      acts.push({ id: "claim", label: "Mark Claimed", icon: PhSealCheck, action: claimPA });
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
  // Priority: save/edit → claim (forward) → unpost (reversal).
  const acts = availableActions.value;
  const preferredOrder = ["save", "edit", "claim", "unpost"];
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
          id: "pa-post",
          name: "Post Pickup Authority",
          group: "Pickup Authority",
          shortcut: "a o",
          action: postPA,
        },
        {
          id: "pa-cancel",
          name: "Cancel Pickup Authority",
          group: "Pickup Authority",
          shortcut: "a c",
          action: () => {
            showCancelModal.value = true;
          },
        },
      );
    }
    if (status === "POSTED" || status === "PRINTED") {
      if (canClaim.value) {
        cmds.push({
          id: "pa-claim",
          name: "Mark Pickup Authority Claimed",
          group: "Pickup Authority",
          shortcut: "a m",
          action: claimPA,
        });
      }
      cmds.push({
        id: "pa-unpost",
        name: "Unpost Pickup Authority",
        group: "Pickup Authority",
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
    // CREATE sends the full payload (header + all lines), unchanged.
    const payload: PickupAuthorityPayload = {
      ...(form as Omit<PickupAuthorityPayload, "items">),
      items: docForm.mappedItems(),
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/pickup-authorities/${created.id}`);
  } else {
    // UPDATE sends a partial patch: only-changed header fields + their `base`
    // values + `base_updated_at`, and `items` only when a line changed. The
    // server field-merges disjoint edits and 409s on a true same-field clash.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<PickupAuthorityPayload>,
    });
    // Re-baseline so a follow-up save diffs against the now-current server state.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}
</script>
