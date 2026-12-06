<template>
  <div class="flex gap-2">
    <UIButton :disabled="isSaving" @click="emit('save')">
      <template #prepend>
        <component :is="isNew ? PhPlus : PhFloppyDisk" weight="bold" />
      </template>
      {{ isSaving ? "Saving..." : isNew ? "Create Item" : "Save" }}
    </UIButton>

    <DropdownMenuRoot v-if="!isNew">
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
            class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm cursor-pointer outline-none data-highlighted:bg-zinc-100"
            @select="duplicateItem">
            <PhCopy weight="bold" class="size-4" />
            Duplicate Item
          </DropdownMenuItem>
          <DropdownMenuItem
            class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm cursor-pointer outline-none text-red-800 data-highlighted:bg-rose-50"
            @select="deleteItem">
            <PhTrash weight="bold" class="size-4" />
            Delete Item
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenuPortal>
    </DropdownMenuRoot>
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
import { PhDotsThree, PhFloppyDisk, PhPlus, PhTrash, PhCopy } from "@phosphor-icons/vue";

const props = defineProps<{
  item?: Record<string, any> | null;
  isNew: boolean;
  isSaving: boolean;
}>();

const emit = defineEmits<{ save: [] }>();

const confirm = useConfirm();
const { remove } = useItemMutations();

/** Clone this item into a fresh draft (identity fields cleared on the new page). */
function duplicateItem() {
  if (props.item?.id) navigateTo(`/items/new?from=${props.item.id}`);
}

async function deleteItem() {
  const item = props.item;
  if (!item?.id) return;

  const ok = await confirm({
    title: "Delete Item",
    description: `Delete item '${item.code} — ${item.description}'? This cannot be undone.`,
    confirmLabel: "Delete",
    action: () => remove(item.id),
    feedbackToast: "Deleting item...",
  });
  if (ok) navigateTo("/items");
}
</script>
