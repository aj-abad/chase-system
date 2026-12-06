<template>
  <tr v-if="empty">
    <td :colspan="colCount" class="px-3 py-6 text-center text-black/40">{{ message }}</td>
  </tr>
</template>

<script setup lang="ts">
defineProps<{
  empty: boolean;
  /** Total column count including the trailing action column. */
  colCount: number;
  message: string;
}>();
</script>
