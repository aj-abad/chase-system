<template>
  <UIScrollArea>
    <div class="p-6">
      <header class="mb-6">
        <h1 class="text-2xl font-medium">Accounting</h1>
        <p class="mt-1 text-sm text-black/50">Accounts payable vouchers and AR credit notes.</p>
      </header>

      <div class="flex max-w-5xl">
        <ul class="grid w-full grid-cols-3 gap-2">
          <li v-for="item in modules" :key="item.to">
            <NuxtLink
              :to="item.to"
              class="bg-white border border-black/10 hover:bg-gray-50 p-3 rounded-xl flex items-start gap-3"
              draggable="false">
              <component :is="item.icon" class="size-6 mt-0.5 shrink-0" weight="duotone" />
              <div>
                <h3 class="font-medium leading-tight mb-0.5">{{ item.label }}</h3>
                <p class="text-sm text-black/40">{{ item.description }}</p>
              </div>
            </NuxtLink>
          </li>
        </ul>
      </div>
    </div>
  </UIScrollArea>
</template>

<script setup lang="ts">
import { PhMoney, PhNote } from "@phosphor-icons/vue";

const modules = [
  {
    to: "/accounting/vouchers",
    label: "Vouchers",
    description: "Record AP disbursements and checks",
    icon: PhMoney,
  },
  {
    to: "/accounting/credit-notes",
    label: "Credit Notes",
    description: "Issue customer credit notes",
    icon: PhNote,
  },
];
</script>
