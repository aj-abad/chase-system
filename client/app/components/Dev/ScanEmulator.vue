<template>
  <div class="fixed bottom-4 right-4 z-50">
    <!-- Toggle button -->
    <button
      v-if="!open"
      class="flex items-center gap-2 rounded-full bg-zinc-900 px-4 py-2 text-xs font-medium text-white shadow-lg hover:bg-zinc-800 cursor-pointer"
      @click="open = true">
      <PhBarcode :size="16" />
      Scanner Emulator
    </button>

    <!-- Panel -->
    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="opacity-0 translate-y-2 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 translate-y-2 scale-95">
      <div v-if="open" class="w-80 rounded-xl border border-zinc-200 bg-white shadow-2xl">
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-2.5">
          <div class="flex items-center gap-2">
            <PhBarcode :size="16" class="text-zinc-500" />
            <span class="text-xs font-semibold text-zinc-700">Scanner Emulator</span>
          </div>
          <button class="text-zinc-400 hover:text-zinc-600 cursor-pointer" @click="open = false">
            <PhX :size="14" weight="bold" />
          </button>
        </div>

        <!-- Disabled banner — scanning gated off upstream -->
        <div
          v-if="disabledReason"
          class="flex items-center gap-1.5 border-b border-amber-100 bg-amber-50 px-4 py-2 text-sm text-amber-700">
          <PhWarning :size="13" weight="fill" class="shrink-0" />
          Scanning disabled — {{ disabledReason }}
        </div>

        <!-- Barcode list -->
        <div class="max-h-72 overflow-y-auto divide-y divide-zinc-50">
          <div v-if="barcodeEntries.length === 0" class="px-4 py-6 text-center text-xs text-zinc-400">
            No barcodes available for this picklist.
          </div>
          <button
            v-for="entry in barcodeEntries"
            :key="entry.id"
            class="w-full flex items-center gap-3 px-4 py-2.5 text-left transition-colors enabled:hover:bg-zinc-50 enabled:cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
            :class="emittingId === entry.id ? 'bg-emerald-50' : ''"
            :disabled="emittingId !== null || !!disabledReason"
            @click="emitBarcode(entry)">
            <div class="flex-1 min-w-0">
              <p class="text-xs font-medium text-zinc-800 truncate">{{ entry.description }}</p>
              <div class="flex items-center gap-2 mt-0.5">
                <span class="font-mono text-[10px] text-zinc-500">{{ entry.barcode }}</span>
                <span class="rounded bg-zinc-100 px-1 py-0.5 text-[10px] font-medium text-zinc-500">{{ entry.uom }}</span>
              </div>
            </div>
            <div class="shrink-0 text-right">
              <span class="text-[10px] tabular-nums" :class="entry.scannedQty >= entry.orderedQty ? 'text-emerald-500' : 'text-zinc-400'">
                {{ entry.scannedQty }}/{{ entry.orderedQty }}
              </span>
            </div>
          </button>
        </div>

        <!-- Footer -->
        <div class="border-t border-zinc-100 px-4 py-2 text-[10px] text-zinc-400">
          {{ disabledReason ? 'Scanning is disabled for this document' : 'Click a barcode to emulate a scan' }}
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { PhBarcode, PhX, PhWarning } from '@phosphor-icons/vue'
import type { PicklistScanItem } from '~/composables/api/types/picklist'

const props = defineProps<{
  scanItems: PicklistScanItem[]
  /** When set, scanning is gated off upstream (e.g. picklist POSTED). Keystrokes
   *  would be silently swallowed by the scanner capture, so disable + explain. */
  disabledReason?: string | null
}>()

const open = ref(false)
const emittingId = ref<number | null>(null)

interface BarcodeEntry {
  id: number
  description: string
  barcode: string
  uom: string
  orderedQty: number
  scannedQty: number
}

const barcodeEntries = computed<BarcodeEntry[]>(() => {
  return props.scanItems
    .map((si) => {
      const barcode = getBarcodeForUom(si)
      if (!barcode) return null
      return {
        id: si.id,
        description: si.item_description,
        barcode,
        uom: si.uom,
        orderedQty: si.ordered_qty,
        scannedQty: si.scanned_qty,
      }
    })
    .filter((e): e is BarcodeEntry => e !== null)
})

function getBarcodeForUom(si: PicklistScanItem): string | null {
  if (!si.item) return null
  switch (si.uom) {
    case 'PC': return si.item.piece_barcode
    case 'CS': return si.item.case_barcode
    case 'WH': return si.item.whole_barcode
    default: return si.item.piece_barcode
  }
}

function emitBarcode(entry: BarcodeEntry) {
  // Guard: scanner capture is gated off upstream — keystrokes would no-op.
  if (props.disabledReason) return
  emittingId.value = entry.id
  const chars = entry.barcode.split('')

  // Dispatch keystrokes at 10ms intervals (well under the 100ms speed gate)
  chars.forEach((char, i) => {
    setTimeout(() => {
      window.dispatchEvent(new KeyboardEvent('keydown', { key: char, bubbles: true }))
    }, i * 10)
  })

  // Send Enter after all characters
  setTimeout(() => {
    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }))
    emittingId.value = null
  }, chars.length * 10)
}
</script>
