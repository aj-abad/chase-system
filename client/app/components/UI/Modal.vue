<template>
  <DialogRoot v-model:open="open">
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-100 bg-black/50" />
      <DialogContent
        class="fixed left-1/2 top-1/2 z-200 w-full max-w-md -translate-x-1/2 -translate-y-1/2 rounded-xl border border-black/10 bg-white p-4 shadow-lg">
        <DialogTitle class="text-lg font-medium">{{ title }}</DialogTitle>
        <DialogDescription v-if="description" class="mt-1 text-sm text-black/50">
          {{ description }}
        </DialogDescription>
        <div class="mt-4">
          <slot />
        </div>
        <div class="mt-6 flex justify-end gap-2">
          <slot name="footer">
            <DialogClose as-child>
              <UIButton variant="secondary">{{ cancelLabel ?? 'Cancel' }}</UIButton>
            </DialogClose>
            <UIButton :disabled="loading || confirmDisabled" @click="$emit('confirm')">
              {{ loading ? 'Saving...' : confirmLabel }}
            </UIButton>
          </slot>
        </div>
        <DialogClose
          class="absolute right-4 top-4 cursor-pointer text-black/40 hover:text-black"
          aria-label="Close">
          <PhX class="size-4" />
        </DialogClose>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>

<script setup lang="ts">
import {
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogOverlay,
  DialogPortal,
  DialogRoot,
  DialogTitle,
} from "reka-ui";
import { PhX } from "@phosphor-icons/vue";

defineProps<{
  title: string;
  description?: string;
  confirmLabel?: string;
  /** Hold the confirm button until the dialog has what it needs. */
  confirmDisabled?: boolean;
  cancelLabel?: string;
  loading?: boolean;
}>();

defineEmits<{
  confirm: [];
}>();

const open = defineModel<boolean>("open", { default: false });
</script>
