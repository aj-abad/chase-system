<template>
  <article
    class="shrink-0 p-4 pr-2 flex items-center bg-white rounded-xl border border-black/10 ">
    <div class="grow min-w-0">
      <p class="truncate text-sm font-medium">
        {{ user?.name || "Loading..." }}
      </p>
      <p class="text-black/60 text-xs truncate">{{ userRole || "Loading..." }}</p>
    </div>
    <button
      :disabled="isLoggingOut"
      class="cursor-pointer rounded-full shrink-0 p-2 hover:bg-black/10 text-black/60 focus:text-black focus:ring-2 focus:ring-black disabled:opacity-50 ml-2"
      @click="logout()">
      <PhPower weight="bold" class="size-4" />
      <span class="sr-only"> Sign out </span>
    </button>
  </article>
</template>

<script setup lang="ts">
import { PhPower } from "@phosphor-icons/vue";

const { user, logout, isLoggingOut } = useAuth();

const roleAliases = {
  DISPATCH_OFFICER: "Dispatch Officer",
  REPORTS: "Reports Staff",
  WH_SUPERVISOR: "Warehouse Supervisor",
  PICKER: "Picker",
  CONSOLIDATOR: "Consolidator",
  SUPERVISORY: "Supervisor",
  BILLER: "Biller",
  CASHIER: "Cashier",
  CLERK: "Clerk",
  MANAGERIAL: "Manager",
  WH_CHECKER: "Warehouse Checker",
  __DEFAULT: "",
} as Record<string, string>;

const userRole = computed(() => {
  if (!user.value) return null;
  return roleAliases[user.value.level || "__DEFAULT"] || user.value.level;
});
</script>
