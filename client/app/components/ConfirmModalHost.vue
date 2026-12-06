<template>
  <UIModal
    v-if="state"
    v-model:open="isOpen"
    :title="state.title"
    :description="state.description"
    :confirm-label="state.confirmLabel"
    :cancel-label="state.cancelLabel"
    @confirm="onConfirm" />
</template>

<script setup lang="ts">
// Singleton host for useConfirm(). Mounted once in app/layouts/default.vue.
const { state, onConfirm, close } = useConfirmHost()

// Escape, backdrop, and the X button all set v-model to false — resolve the
// caller's promise with false when that happens.
const isOpen = computed({
  get: () => state.value !== null,
  set: (v) => {
    if (!v) close(false)
  },
})
</script>
