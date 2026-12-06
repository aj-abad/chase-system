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
      title="Cancel Van Loading"
      description="This action cannot be undone."
      confirm-label="Cancel Van Loading"
      @confirm="cancelVl">
      <UIInput
        v-model="cancelReason"
        label="Reason for cancellation"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost Van Loading"
      description="Reverts this van loading from POSTED back to RELEASED so returns can be re-recorded."
      confirm-label="Unpost"
      @confirm="unpostVl">
      <UIInput
        v-model="unpostReason"
        label="Reason for unposting"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhDotsThree, PhFloppyDisk, PhPencilSimple, PhPlus } from "@phosphor-icons/vue";
import {
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuPortal,
  DropdownMenuRoot,
  DropdownMenuTrigger,
} from "reka-ui";
import type { Component } from "vue";
import type {
  VanLoading,
  VanLoadingLinePayload,
  VanLoadingPayload,
} from "~/composables/api/types/van-loading";

const doc = inject<Ref<VanLoading | undefined>>("doc")!;
const form = inject<Partial<VanLoadingPayload>>("form")!;
const lineItems = inject<Ref<VanLoadingLinePayload[]>>("lineItems")!;
const returnItems = inject<Ref<Record<string, any>[]>>("returnItems")!;
const docForm = inject("docForm") as ReturnType<typeof useDocumentForm>;

const route = useRoute();
const isNew = computed(() => route.params.id === "new");
const status = computed(() => doc.value?.status);
// Whether the document's status permits editing at all (gates the Edit button).
// The actual edit/readonly state is `isEditing`, shared via docForm.
const statusEditable = computed(
  () => isNew.value || status.value === "OPEN" || status.value === "LOADING",
);
const { isEditing } = docForm;

const { create, update, release, recordReturns, post, unpost, cancel } = useVanLoadingMutations();
const confirm = useConfirm();

async function save() {
  if (isNew.value) {
    // Create sends the full document — no baseline to diff against yet.
    const payload: VanLoadingPayload = {
      salesman_id: form.salesman_id ?? null,
      delivery_date: form.delivery_date ?? null,
      location: form.location ?? null,
      vehicle: form.vehicle ?? null,
      vehicle_desc: form.vehicle_desc ?? null,
      area: form.area ?? null,
      route: form.route ?? null,
      remarks: form.remarks ?? null,
      items: docForm.mappedItems() as VanLoadingPayload["items"],
    };
    const created = await create(payload);
    docForm.endEdit();
    navigateTo(`/transactions/van-loadings/${created.id}`);
  } else {
    // Update sends only changed fields + the baseline, so the server can
    // field-merge concurrent edits and 409 only on a real same-field collision.
    const updated = await update({
      id: route.params.id as string,
      payload: docForm.buildPatch() as Partial<VanLoadingPayload>,
    });
    // Re-baseline to the saved state; the follow-up refetch reconciles any
    // fields another user changed in the merge.
    docForm.captureBaseline(updated as { updated_at?: string | null });
    // Back to readonly view after a successful save.
    docForm.endEdit();
  }
}

async function releaseVl() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Release Van",
    description: `Release van loading #${docNo}? This loads the van and decrements stock for every loaded item.`,
    confirmLabel: "Release",
    action: () => release(route.params.id as string),
    feedbackToast: "Releasing van loading...",
  });
}

async function saveReturns() {
  await recordReturns({
    id: route.params.id as string,
    returns: returnItems.value.map((r) => ({
      item_id: r.item_id,
      in_qty: Number(r.in_qty) || 0,
    })),
  });
}

async function postVl() {
  const docNo = doc.value?.id ?? route.params.id;
  await confirm({
    title: "Post Van Loading",
    description: `Confirm posting van loading #${docNo}?`,
    confirmLabel: "Post",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting van loading...",
  });
}

function printVl() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/van-loadings/${route.params.id}`, "_blank");
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelVl() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostVl() {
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
        label: isNew.value ? "Create Van Loading" : "Save",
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

  if (!isNew.value && (status.value === "OPEN" || status.value === "LOADING")) {
    acts.push(
      { id: "release", label: "Mark as Released", action: releaseVl },
      {
        id: "cancel",
        label: "Cancel Van Loading",
        variant: "destructive",
        action: () => {
          showCancelModal.value = true;
        },
      },
    );
  }

  if (status.value === "RELEASED") {
    acts.push(
      { id: "returns", label: "Record Returns", action: saveReturns },
      { id: "post", label: "Post", action: postVl },
    );
  }

  if (status.value === "POSTED") {
    acts.push(
      { id: "print", label: "Print", action: printVl },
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
  const preferredOrder = ["save", "edit", "returns", "unpost", "print"];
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
