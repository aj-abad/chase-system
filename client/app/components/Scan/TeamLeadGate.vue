<template>
  <DialogRoot :open="open">
    <DialogPortal>
      <DialogOverlay class="fixed inset-0 z-100 bg-black/30 backdrop-blur-[2px]" />
      <DialogContent
        class="fixed left-1/2 top-1/2 z-200 w-full max-w-md -translate-x-1/2 -translate-y-1/2 rounded-xl border border-black/10 bg-white p-5 shadow-xl focus:outline-none"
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
          <PhUsersThree :size="24" class="text-black/60" weight="fill" />
          <div class="min-w-0 flex-1">
            <DialogTitle class="text-lg font-semibold">Who is the team leader?</DialogTitle>
            <DialogDescription class="mt-0.5 text-sm text-black/60">
              Name the team leader accountable for this picking session before scanning starts.
            </DialogDescription>
          </div>
        </div>

        <div class="mt-4">
          <SharedSelectTeamLead v-model="teamLeadId" />
        </div>

        <p v-if="error" class="mt-2 text-xs text-red-600">{{ error }}</p>

        <div class="mt-5 flex justify-end">
          <UIButton :disabled="!teamLeadId || saving" @click="confirm">
            {{ saving ? "Saving…" : "Start scanning" }}
          </UIButton>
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
import { PhUsersThree, PhX } from "@phosphor-icons/vue";

/**
 * The team leader prompt that opens a picking session.
 *
 * Legacy asks for it the moment a scan starts and prints it on the release, so
 * every WRR says who was accountable for the goods leaving (139,221 of 139,230
 * legacy WRRs carry one). The picklist's own team lead is a planning field the
 * office often leaves blank, so the station names one here and scanning stays
 * locked until it does.
 */
const props = defineProps<{ open: boolean; saving?: boolean; error?: string | null }>();
const emit = defineEmits<{ confirm: [teamLeadId: number] }>();

const teamLeadId = ref<number | null>(null);

function confirm() {
  if (teamLeadId.value) emit("confirm", teamLeadId.value);
}

function preventClose(e: Event) {
  e.preventDefault();
}
</script>
