<template>
  <tr v-if="isEmpty">
    <td :colspan="readonly ? 6 : 7" class="px-3 py-6 text-center text-black/40">
      <template v-if="readonly">
        <span>There are no linked order slips for this picklist.</span>
      </template>
      <template v-else>
        <span>No order slips selected. Click "Add Order Slip" to begin.</span>
      </template>
    </td>
  </tr>
</template>

<script setup lang="ts">
interface Props {
  readonly: boolean;
  isEmpty: boolean;
}

defineProps<Props>();
</script>
