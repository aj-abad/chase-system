<template>
  <div v-bind="attrs" class="text-xs bg-white p-2 border border-black/10 rounded-lg  leading-relaxed">
    <div class="text-black/60">{{ formattedTime }}</div>
    <div class="text-black/40 text-xxs">{{ formattedDate }}</div>
  </div>
</template>

<script setup lang="ts">
import { format } from "date-fns";

defineOptions({ inheritAttrs: false });
const attrs = useAttrs();

const { $api } = useNuxtApp();
const SYNC_MS = 10 * 60 * 1000;

const now = ref<Date | null>(null);
let epoch = 0;
let perfBase = 0;

const formattedDate = computed(() => (now.value ? format(now.value, "EEE, MMM d, yyyy") : "—"));
const formattedTime = computed(() => (now.value ? format(now.value, "HH:mm:ss") : "—"));

async function sync() {
  try {
    const { datetime } = await $api<{ datetime: string }>("/time");
    // Strip TZ offset so the string parses as the server's wall-clock time
    // regardless of the browser's timezone; date-fns formats local fields.
    epoch = new Date(datetime.replace(/[+-]\d{2}:\d{2}$/, "")).getTime();
    perfBase = performance.now();
    now.value = new Date(epoch);
  } catch {
    // Keep ticking from last sync
  }
}

let tick: ReturnType<typeof setInterval>;
let syncTimer: ReturnType<typeof setInterval>;

onMounted(() => {
  sync();
  tick = setInterval(() => {
    if (epoch) now.value = new Date(epoch + (performance.now() - perfBase));
  }, 1000);
  syncTimer = setInterval(sync, SYNC_MS);
});

onUnmounted(() => {
  clearInterval(tick);
  clearInterval(syncTimer);
});
</script>
