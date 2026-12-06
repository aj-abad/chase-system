<template>
  <CollapsibleRoot v-model:open="activityOpen" class="relative flex min-h-screen overflow-hidden">
    <aside class="h-screen w-56 flex flex-col relative shrink-0 bg-zinc-100 p-2 pr-0 gap-2">
      <Account />
      <MainNav class="relative z-20" />
      <SharedAccurateTime class="mt-auto shrink-0" />
    </aside>

    <div class="grow min-w-0 bg-zinc-100 h-screen overflow-hidden">
      <slot />
    </div>

    <AnimatePresence :initial="false">
      <motion.aside
        v-if="activityOpen && isLargeScreen"
        key="live-activity"
        class="h-screen shrink-0 flex justify-end overflow-hidden bg-zinc-100"
        :initial="{ width: 0, opacity: 0 }"
        :animate="{ width: PANEL_WIDTH, opacity: 1 }"
        :exit="{ width: 0, opacity: 0 }"
        :transition="{ duration: 0.18, ease: [0.4, 0, 0.2, 1] }">
        <!-- Fixed-width inner keeps the card from squishing while width animates -->
        <div class="h-full shrink-0 py-2 pr-2" :style="{ width: `${PANEL_WIDTH}px` }">
          <LiveActivityPanel />
        </div>
      </motion.aside>
    </AnimatePresence>

    <!-- Reopen handle (lg+ only, shown while collapsed) -->
    <CollapsibleTrigger v-if="isLargeScreen && !activityOpen" as-child>
      <motion.button
        type="button"
        aria-label="Show live activity"
        class="hidden"
        :initial="{ opacity: 0, scale: 0.9 }"
        :animate="{ opacity: 1, scale: 1 }"
        :transition="{ duration: 0.15 }">
        Show Live Activity
      </motion.button>
    </CollapsibleTrigger>

    <ConfirmModalHost />
  </CollapsibleRoot>
</template>

<script setup lang="ts">
import { AnimatePresence, motion } from "motion-v";
import { CollapsibleRoot, CollapsibleTrigger } from "reka-ui";

useGlobalCommands();

const PANEL_WIDTH = 336;
const isLargeScreen = useMediaQuery("(min-width: 1024px)");
const activityOpen = ref(false);

useCommands(
  computed(() => [
    {
      id: "layout:toggle-activity",
      name: activityOpen.value ? "Hide Live Activity" : "Show Live Activity",
      group: "View",
      shortcut: "mod+shift+a",
      action: () => {
        activityOpen.value = !activityOpen.value;
      },
    },
  ]),
);
</script>
