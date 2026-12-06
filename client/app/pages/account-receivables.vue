<template>
  <div v-if="isIndex" class="p-6">
    <header class="mb-6">
      <h1 class="text-xl font-medium">Account Receivables</h1>
      <p class="mt-1 text-sm text-black/50">Manage credit sales collections, payments, and aging analysis.</p>
    </header>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
      <NuxtLink
        v-for="item in modules"
        :key="item.to"
        :to="item.to"
        class="flex flex-col rounded-xl border border-black/10 bg-white px-5 py-4 hover:border-black/20 hover:bg-zinc-50">
        <span class="text-sm font-medium">{{ item.label }}</span>
        <span class="mt-1 text-xs text-black/40">{{ item.description }}</span>
      </NuxtLink>
    </div>
  </div>

  <NuxtPage v-else />
</template>

<script setup lang="ts">
const route = useRoute()
const isIndex = computed(() => route.path === '/account-receivables' || route.path === '/account-receivables/')

const modules = [
  { to: '/account-receivables/ledgers', label: 'AR Ledgers', description: 'Group credit sales invoices for collection' },
  { to: '/account-receivables/payments', label: 'AR Payments', description: 'Reconcile collections against remittance slips' },
  { to: '/account-receivables/aging', label: 'Aging Report', description: 'View outstanding AR balances by age bucket' },
  { to: '/account-receivables/cheques', label: 'Cheques', description: 'Cheque register — deposit, clear and bounce customer cheques' },
  { to: '/account-receivables/cheques/maturity', label: 'Cheque Maturity', description: 'Postdated cheques due by maturity bucket' },
]
</script>
