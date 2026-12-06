<template>
  <UIScrollArea>
    <div class="p-6">
      <header class="mb-6">
        <h1 class="text-2xl font-medium">Cashier</h1>
        <p class="mt-1 text-sm text-black/50">Payment collection, remittance entry, and bank deposits.</p>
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
import { PhBank, PhHandCoins, PhSwap } from '@phosphor-icons/vue'

const modules = [
  { to: '/cashier/remittances', label: 'Remittance Slips', description: 'Record cash and cheque collections from salesmen', icon: PhHandCoins },
  { to: '/cashier/deposits', label: 'Cashier Deposits', description: 'Group posted remittances into bank deposits', icon: PhBank },
  { to: '/cashier/switchings', label: 'Switchings', description: 'Withdraw and swap cheques', icon: PhSwap },
]
</script>
