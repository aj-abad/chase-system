<template>
  <NuxtRouteAnnouncer />
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
  <Toaster rich-colors position="top-right" />
  <CmdkPalette />
  <CmdkSequenceIndicator />
</template>

<script setup lang="ts">
import { Toaster, toast } from "vue-sonner";
import "vue-sonner/style.css";

const nuxtApp = useNuxtApp();
nuxtApp.hook("cmdk:error", (err, cmd) => {
  toast.error(`"${cmd.name}" failed: ${(err as Error).message}`);
});
</script>

<style>
* {
  @apply select-none;
}
</style>
