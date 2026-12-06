<template>
  <div class="flex items-center gap-2">
    <div class="relative flex-1">
      <input
        ref="inputRef"
        v-model="code"
        type="text"
        :placeholder="placeholder"
        class="w-full rounded-lg border border-black/20 bg-white px-3 py-2 text-sm font-mono focus:border-black focus:ring-2 focus:ring-black/10 focus:ring-offset-2 focus:outline-none"
        :disabled="disabled"
        @keydown.enter.prevent="handleScan" />
      <span v-if="lastScanned" class="absolute right-2 top-1/2 -translate-y-1/2 text-xs text-emerald-600">
        {{ lastScanned }}
      </span>
    </div>
    <UIButton
      :disabled="disabled || !code"
      @click="handleScan"
      class="px-3 shrink-0">
      <span class="text-xs">Scan</span>
    </UIButton>
  </div>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  disabled?: boolean
  placeholder?: string
}>(), {
  placeholder: 'Scan barcode or enter item code...',
})

const emit = defineEmits<{
  scan: [code: string]
}>()

const inputRef = ref<HTMLInputElement | null>(null)
const code = ref('')
const lastScanned = ref('')

function handleScan() {
  const trimmed = code.value.trim()
  if (!trimmed) return

  emit('scan', trimmed)
  lastScanned.value = trimmed
  code.value = ''

  // Re-focus for rapid consecutive scans
  nextTick(() => inputRef.value?.focus())
}

// Auto-focus on mount
onMounted(() => {
  nextTick(() => inputRef.value?.focus())
})
</script>
