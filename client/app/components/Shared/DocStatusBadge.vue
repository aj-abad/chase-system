<template>
  <SharedStatusBadge :status="docStatus" :palette="palette" />
</template>

<script setup lang="ts">
// Per-document doc statuses. Thin wrapper over SharedStatusBadge — see there
// for the dot + Title-Cased label markup and the unknown-value fallback.
interface Props {
  docStatus?: DocumentStatus;
}

const palette: Record<string, { dot: string; text: string }> = {
  OPEN:        { dot: "bg-amber-500",   text: "text-amber-900"   },
  SCANNING:    { dot: "bg-purple-500",  text: "text-purple-900"  },
  SCAN_STAGED: { dot: "bg-purple-400",  text: "text-purple-800"  },
  COMPLETING:  { dot: "bg-fuchsia-500", text: "text-fuchsia-900" },
  PENDING:   { dot: "bg-orange-500",  text: "text-orange-900"  },
  RELEASED:  { dot: "bg-teal-500",    text: "text-teal-900"    },
  LOADING:   { dot: "bg-indigo-500",  text: "text-indigo-900"  },
  PRINTED:   { dot: "bg-green-500",   text: "text-green-900"   },
  POSTED:    { dot: "bg-blue-500",    text: "text-blue-900"    },
  CLOSED:    { dot: "bg-slate-500",   text: "text-slate-900"   },
  CLEARED:   { dot: "bg-emerald-500", text: "text-emerald-900" },
  RETURNED:  { dot: "bg-rose-500",    text: "text-rose-900"    },
  CANCELLED: { dot: "bg-black/20",    text: "text-neutral-400" },
};

const { docStatus } = defineProps<Props>();
</script>
