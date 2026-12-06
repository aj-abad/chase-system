<template>
  <div class="grow min-h-0 flex flex-col">
    <nav
      class="flex flex-col gap-2 overflow-hidden bg-white rounded-xl border border-black/10 min-h-0">
      <UIScrollArea viewport-class="py-2 px-2">
        <div
          v-for="(items, category, i) in visibleLinks"
          :key="category"
          class="flex flex-col gap-1"
          :class="{ 'mb-2': Object.keys(visibleLinks).length - 1 !== i }">
          <h3 class="text-black/40 text-xs font-medium px-2 pt-1">
            {{ category }}
          </h3>
          <ul class="flex flex-col gap-1">
            <li v-for="link in items" :key="link.name">
              <NuxtLink
                :to="link.href"
                class="flex items-center gap-3 text-sm px-2 py-1.5 rounded hover:bg-black/10 truncate"
                draggable="false">
                <component :is="link.icon" class="size-5" weight="duotone" />
                {{ link.name }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </UIScrollArea>
    </nav>
  </div>
</template>

<script setup lang="ts">
import {
  PhArrowsLeftRight,
  PhCalculator,
  PhCashRegister,
  PhChatDots,
  PhCubeFocus,
  PhDatabase,
  PhFloppyDisk,
  PhHandCoins,
  PhPackage,
  PhShieldCheck,
  PhStamp,
  PhTable,
  PhTruck,
  PhUsers,
  PhWarningCircle
} from "@phosphor-icons/vue";
import type { Component } from "vue";

type NavLink = {
  name: string;
  href: string;
  icon: Component;
  /** Permission key(s) required to see this link. Omit for always-visible links. */
  permission?: string | string[];
};

const links: Record<string, NavLink[]> = {
  Insights: [
    {
      name: "Reports",
      href: "/reports",
      icon: PhTable,
    },
  ],
  Operations: [
    {
      name: "Transactions",
      href: "/transactions",
      icon: PhArrowsLeftRight,
    },
    {
      name: "Scan",
      href: "/scan",
      icon: PhCubeFocus,
    },
    {
      name: "SMS Orders",
      href: "/sms-orders",
      icon: PhChatDots,
    },
    {
      name: "SMS Bad Orders",
      href: "/sms-bad-orders",
      icon: PhWarningCircle,
    },
    {
      name: "Cashier",
      href: "/cashier",
      icon: PhCashRegister,
    },
    {
      name: "Dispatch Clearing",
      href: "/dispatch-clearing",
      icon: PhStamp,
    },
  ],
  Finance: [
    {
      name: "Account Receivables",
      href: "/account-receivables",
      icon: PhHandCoins,
    },
    {
      name: "Accounting",
      href: "/accounting",
      icon: PhCalculator,
    },
  ],
  Maintenance: [
    {
      name: "Lookup Data",
      href: "/lookup-data",
      icon: PhDatabase,
    },
    {
      name: "Items",
      href: "/items",
      icon: PhPackage,
    },
    {
      name: "Customers",
      href: "/customers",
      icon: PhUsers,
    },
    {
      name: "Suppliers",
      href: "/suppliers",
      icon: PhTruck,
    },
    {
      name: "Database Backups",
      href: "/database-backups",
      icon: PhFloppyDisk,
    },
  ],
  Administration: [
    {
      name: "User Access",
      href: "/access/users",
      icon: PhShieldCheck,
      permission: ["users.view", "roles.view"],
    },
  ],
};

const { can, canAny } = usePermissions();

// Filter links by permission and drop any category left with no visible links.
// Links without a `permission` are always shown.
const visibleLinks = computed<Record<string, NavLink[]>>(() => {
  const result: Record<string, NavLink[]> = {};
  for (const [category, items] of Object.entries(links)) {
    const filtered = items.filter((link) => {
      if (!link.permission) return true;
      return Array.isArray(link.permission) ? canAny(link.permission) : can(link.permission);
    });
    if (filtered.length) result[category] = filtered;
  }
  return result;
});
</script>

<style scoped>
@reference "tailwindcss";
a {
  @apply text-black/60;
  &.router-link-active {
    @apply bg-emerald-600/20 text-black;
  }
}
</style>
