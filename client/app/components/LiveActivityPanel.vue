<template>
  <aside
    class="flex h-full w-full flex-col overflow-hidden rounded-xl border border-black/10 bg-white">
    <header class="flex items-center gap-2 border-b border-black/5 px-4 py-3">
      <h2 class="text-sm font-semibold text-zinc-800">Live Activity</h2>

      <CollapsibleTrigger as-child>
        <button
          type="button"
          aria-label="Collapse live activity"
          class="ml-auto grid size-7 place-items-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-800">
          <PhCaretRight class="size-4" />
        </button>
      </CollapsibleTrigger>
    </header>

    <!-- Feed (scaffold: placeholder rows, replace with Reverb events) -->
    <UIScrollArea root-class="flex-1 min-h-0" viewport-class="px-3 py-3">
      <ul class="flex flex-col gap-1">
        <li
          v-for="item in placeholderItems"
          :key="item.id"
          class="flex items-start gap-3 rounded-lg px-2 py-2.5 hover:bg-zinc-50">
          <PhBroadcast class="mt-0.5 size-4 shrink-0 text-zinc-400" weight="duotone" />
          <div class="min-w-0 flex-1 space-y-1.5">
            <div class="h-2.5 rounded bg-zinc-200" :class="item.wide ? 'w-3/4' : 'w-1/2'" />
            <div class="h-2 w-1/3 rounded bg-zinc-100" />
          </div>
          <span class="shrink-0 text-[10px] tabular-nums text-zinc-300">--:--</span>
        </li>
      </ul>

      <p class="px-2 py-6 text-center text-xs text-zinc-400">Waiting for live events…</p>
    </UIScrollArea>

    <!-- Footer: Reverb connection status (scaffold) -->
    <footer class="flex items-center gap-2 border-t border-black/5 px-4 py-2.5">
      <span class="size-2 shrink-0 rounded-full bg-current" />
      <span class="text-xs text-black/40">Not connected</span>
    </footer>
  </aside>
</template>

<script setup lang="ts">
import { CollapsibleTrigger } from "reka-ui";
import { PhBroadcast, PhCaretRight } from "@phosphor-icons/vue";

// Placeholder rows — swap for real Reverb activity events later.
const placeholderItems = Array.from({ length: 8 }, (_, i) => ({ id: i, wide: i % 2 === 0 }));
</script>
