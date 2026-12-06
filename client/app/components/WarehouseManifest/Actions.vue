<template>
  <div class="flex gap-2">
    <UIButton
      v-if="primaryAction"
      :variant="primaryAction.variant"
      :disabled="generating"
      @click="primaryAction.action()">
      <template v-if="primaryAction.icon" #prepend>
        <component :is="primaryAction.icon" weight="bold" />
      </template>
      {{ primaryAction.label }}
    </UIButton>

    <DropdownMenuRoot v-if="menuActions.length">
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
      title="Cancel WRR"
      description="This action cannot be undone."
      confirm-label="Cancel WRR"
      @confirm="cancelWrr">
      <UIInput v-model="cancelReason" label="Reason for cancellation" placeholder="Enter reason..." class="text-sm" />
    </UIModal>
    <UIModal
      v-model:open="showUnpostModal"
      title="Unpost WRR"
      description="Reverts this WRR to OPEN. Blocked once dispatched (DO) or remitted (RS)."
      confirm-label="Unpost"
      @confirm="unpostWrr">
      <UIInput v-model="unpostReason" label="Reason for unposting" placeholder="Enter reason..." class="text-sm" />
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
import { PhDotsThree, PhPrinter, PhReceipt } from "@phosphor-icons/vue";
import type { Component } from "vue";

const doc = inject<Ref<Record<string, any> | undefined>>("doc")!;

const route = useRoute();
const id = computed(() => route.params.id as string);

const { post, cancel, unpost } = useDocumentMutations({ endpoint: "warehouse-manifests" });
const { createFromWrr } = useSalesInvoiceMutations();
const confirm = useConfirm();

const status = computed(() => doc.value?.doc_status_name as string | undefined);
const hasDocuments = computed(() => (doc.value?.documents?.length ?? 0) > 0);
// Mirror the backend downstream guard: no unpost once dispatched/remitted.
const canUnpost = computed(() => !doc.value?.do_tag && !doc.value?.rs_tag);

function printWrr() {
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/print/warehouse-manifests/${id.value}`, "_blank");
}

async function postWrr() {
  await confirm({
    title: "Post WRR",
    description: `Post warehouse release report #${doc.value?.id}?`,
    confirmLabel: "Post",
    action: () => post(id.value),
    feedbackToast: "Posting WRR...",
  });
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelWrr() {
  await cancel({ id: id.value, reason: cancelReason.value });
  showCancelModal.value = false;
  cancelReason.value = "";
}

const showUnpostModal = ref(false);
const unpostReason = ref("");
async function unpostWrr() {
  await unpost({ id: id.value, reason: unpostReason.value });
  showUnpostModal.value = false;
  unpostReason.value = "";
}

const generating = ref(false);
async function generateInvoices() {
  if (!doc.value?.documents?.length) return;
  generating.value = true;
  try {
    const created: number[] = [];
    for (const d of doc.value.documents) {
      try {
        const si = await createFromWrr(d.id);
        created.push(si.id);
      } catch (err: any) {
        if (err?.data?.sales_invoice_id) created.push(err.data.sales_invoice_id);
      }
    }
    if (created.length === 1) navigateTo(`/transactions/sales-invoices/${created[0]}`);
    else if (created.length > 1) navigateTo("/transactions/sales-invoices");
  } finally {
    generating.value = false;
  }
}

type AvailableAction = {
  id: string;
  label: string;
  variant?: "primary" | "secondary" | "destructive";
  icon?: Component;
  action: () => void | Promise<void>;
};

const availableActions = computed<AvailableAction[]>(() => {
  const s = status.value;
  const acts: AvailableAction[] = [];
  if (!s) return acts;

  if (s === "OPEN") {
    acts.push({ id: "post", label: "Post", action: postWrr });
    acts.push({
      id: "cancel",
      label: "Cancel WRR",
      variant: "destructive",
      action: () => {
        showCancelModal.value = true;
      },
    });
  }

  if (s === "POSTED" || s === "PRINTED") {
    acts.push({ id: "print", label: s === "PRINTED" ? "Reprint" : "Print", icon: PhPrinter, action: printWrr });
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

  if (s !== "CANCELLED" && hasDocuments.value) {
    acts.push({
      id: "generate",
      label: generating.value ? "Generating..." : "Generate Invoices",
      icon: PhReceipt,
      action: generateInvoices,
    });
  }

  return acts;
});

// Primary: Post when OPEN, otherwise Generate Invoices (the main downstream step).
const primaryAction = computed<AvailableAction | null>(() => {
  const targetId = status.value === "OPEN" ? "post" : "generate";
  return (
    availableActions.value.find((a) => a.id === targetId) ?? availableActions.value[0] ?? null
  );
});

const menuActions = computed(() =>
  availableActions.value.filter((a) => a.id !== primaryAction.value?.id),
);
</script>
