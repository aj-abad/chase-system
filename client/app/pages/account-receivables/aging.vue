<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div>
        <h1 class="text-lg font-semibold">AR Aging Report</h1>
      </div>
    </header>

    <div class="mb-2 flex flex-wrap items-end gap-3 shrink-0">
      <UIDatePicker v-model="filters.as_of_date" label="As of Date" container-class="w-48" />
      <UIInput
        v-model="filters.customer_code"
        label="Customer Code"
        placeholder="Filter by customer..."
        container-class="w-48"
        class="bg-white text-xs" />
      <UIInput
        v-model="filters.salesman_id"
        label="Salesman ID"
        placeholder="Filter by salesman..."
        container-class="w-48"
        class="bg-white text-xs" />
      <UIButton @click="refetch" size="sm">
        <span class="text-xs">Refresh</span>
      </UIButton>
    </div>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table class="w-full text-xs transition-opacity duration-150" :class="isFetching ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-black/60">Customer</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Company</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">Current</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">30 Days</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">60 Days</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">90 Days</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">Over 90</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">Total</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isFetching && agingData.length === 0">
            <td colspan="8" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-for="row in agingData"
            :key="row.customer_code"
            class="border-b border-black/5 last:border-0 hover:bg-zinc-50/80">
            <td class="px-4 py-3">{{ row.customer_code }}</td>
            <td class="px-4 py-3">{{ row.company }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(row.current) }}</td>
            <td class="px-4 py-3 text-right tabular-nums" :class="row.days_30 > 0 ? 'text-amber-600' : ''">{{ formatCurrency(row.days_30) }}</td>
            <td class="px-4 py-3 text-right tabular-nums" :class="row.days_60 > 0 ? 'text-orange-600' : ''">{{ formatCurrency(row.days_60) }}</td>
            <td class="px-4 py-3 text-right tabular-nums" :class="row.days_90 > 0 ? 'text-red-600' : ''">{{ formatCurrency(row.days_90) }}</td>
            <td class="px-4 py-3 text-right tabular-nums" :class="row.over_90 > 0 ? 'text-red-700 font-semibold' : ''">{{ formatCurrency(row.over_90) }}</td>
            <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ formatCurrency(row.total) }}</td>
          </tr>
          <tr v-if="!isFetching && agingData.length === 0">
            <td colspan="8" class="px-4 py-8 text-center text-black/40">No outstanding AR found.</td>
          </tr>
          <!-- Summary row -->
          <tr v-if="agingData.length > 0" class="bg-zinc-50 border-t border-black/10 font-semibold">
            <td class="px-4 py-3" colspan="2">Total</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(totals.current) }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(totals.days_30) }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(totals.days_60) }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(totals.days_90) }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(totals.over_90) }}</td>
            <td class="px-4 py-3 text-right tabular-nums">{{ formatCurrency(totals.total) }}</td>
          </tr>
        </tbody>
      </table>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
const filters = ref({
  as_of_date: new Date().toISOString().slice(0, 10),
  customer_code: '',
  salesman_id: '',
})

const { data, isFetching, refetch } = useArAgingQuery(filters)

const agingData = computed(() => data.value ?? [])

const totals = computed(() => {
  const t = { current: 0, days_30: 0, days_60: 0, days_90: 0, over_90: 0, total: 0 }
  for (const row of agingData.value) {
    t.current += Number(row.current) || 0
    t.days_30 += Number(row.days_30) || 0
    t.days_60 += Number(row.days_60) || 0
    t.days_90 += Number(row.days_90) || 0
    t.over_90 += Number(row.over_90) || 0
    t.total += Number(row.total) || 0
  }
  return t
})

const { formatCurrency } = useFormatters()
</script>
