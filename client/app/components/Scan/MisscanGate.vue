<template>
  <DialogRoot :open="open">
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-100 bg-rose-950/30 backdrop-blur-[2px]" />
      <DialogContent
        class="fixed left-1/2 top-1/2 z-200 w-full max-w-lg -translate-x-1/2 -translate-y-1/2 rounded-xl border border-rose-200 bg-white p-5 shadow-xl focus:outline-none"
        @escape-key-down="preventClose"
        @pointer-down-outside="preventClose"
        @interact-outside="preventClose">
        <button
          class="absolute right-3 top-3 rounded-full p-1.5 text-black/40 hover:bg-zinc-100 hover:text-black cursor-pointer"
          aria-label="Close and return to scan home"
          @click="navigateTo('/scan/')">
          <PhX class="size-5" />
        </button>
        <div class="flex items-start gap-3">
          <PhWarningOctagon :size="24" class="text-rose-600" weight="fill" />
          <div class="min-w-0 flex-1">
            <DialogTitle class="text-lg font-semibold text-rose-700">
              Misscanned items detected
            </DialogTitle>
            <DialogDescription class="mt-0.5 text-sm text-black/60">
              Scanning is paused. Please correct discrepancies before proceeding.
            </DialogDescription>
          </div>
        </div>

        <div class="mt-4">
          <ScanMisscans
            :items="items"
            :unknown-scans="unknownScans"
            :clearable="clearable"
            :clearing="clearing"
            @clear="emit('clear')"
            @clear-unknown="emit('clear-unknown')" />
        </div>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>

<script setup lang="ts">
import {
  DialogContent,
  DialogDescription,
  DialogOverlay,
  DialogPortal,
  DialogRoot,
  DialogTitle,
} from "reka-ui";
import { PhWarningOctagon, PhX } from "@phosphor-icons/vue";
import type { ScanItem, UnknownScan } from "./types";

defineProps<{
  /** Whether misscans are present. The gate is shown (and locks the page) while true. */
  open: boolean;
  items: ScanItem[];
  unknownScans: UnknownScan[];
  clearable?: boolean;
  clearing?: boolean;
}>();

const emit = defineEmits<{
  "clear-unknown": [];
  clear: [];
}>();

/**
 * Keep the gate non-dismissable: the only way out is to resolve the misscans
 * (clear unknown scans / fix over-quantity lines), which flips `open` to false.
 */
function preventClose(event: Event) {
  event.preventDefault();
}
</script>
