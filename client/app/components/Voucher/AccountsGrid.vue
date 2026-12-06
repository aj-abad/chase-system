<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <div class="flex items-center gap-3">
        <h3>GL Distribution</h3>
        <span
          class="rounded-full px-2 py-0.5 text-xs font-medium"
          :class="
            isBalanced
              ? 'bg-emerald-100 text-emerald-700'
              : 'bg-red-100 text-red-700'
          ">
          {{ isBalanced ? "Balanced ✓" : "Out of Balance" }}
        </span>
      </div>
      <UIButton v-if="!readonly" @click="addLine" size="sm">
        <template #prepend><PhPlus weight="bold" class="size-3" /></template>
        Add Account
      </UIButton>
    </div>
    <table class="w-full text-xs">
      <thead class="bg-zinc-50 border-b border-black/10 ">
        <tr>
          <th class="th-sm text-right w-10">#</th>
          <th class="th-sm w-[28ch]">Account</th>
          <th class="th-sm">Particulars</th>
          <th class="th-sm text-right w-[16ch]">Debit (₱)</th>
          <th class="th-sm text-right w-[16ch]">Credit (₱)</th>
          <th v-if="!readonly" class="th-sm w-10"></th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(line, index) in accounts"
          :key="index"
          class="border-t border-black/5 hover:bg-zinc-50/50">
          <td class="px-3 py-2 text-right text-black/40">{{ index + 1 }}</td>
          <td class="px-3 py-2">
            <UISearchableSelect
              v-if="!readonly"
              sr-only
              label="Account"
              :model-value="line.account_code"
              v-model:search-term="accountSearch"
              :options="accountOptions"
              :is-searching="isSearchingAccounts"
              :selected-label="accountLabel(line)"
              async
              placeholder="Search account..."
              @update:model-value="(v) => onAccountSelect(index, v as string)" />
            <span v-else>{{ accountLabel(line) || "—" }}</span>
          </td>
          <td class="px-3 py-2">
            <UIInput
              v-if="!readonly"
              sr-only
              label="Particulars"
              v-model="line.particulars"
              class="text-xs"
              placeholder="Particulars..." />
            <span v-else>{{ line.particulars }}</span>
          </td>
          <td class="px-3 py-2 text-right">
            <UINumberInput
              v-if="!readonly"
              sr-only
              label="Debit"
              v-model="line.debit"
              class="text-xs text-right" />
            <span v-else class="tabular-nums">{{ formatCurrency(line.debit) }}</span>
          </td>
          <td class="px-3 py-2 text-right">
            <UINumberInput
              v-if="!readonly"
              sr-only
              label="Credit"
              v-model="line.credit"
              class="text-xs text-right" />
            <span v-else class="tabular-nums">{{ formatCurrency(line.credit) }}</span>
          </td>
          <td v-if="!readonly" class="px-3 py-2 text-center">
            <button
              class="text-black/30 hover:text-red-600 cursor-pointer"
              @click="removeLine(index)">
              <PhTrash class="size-3.5" />
            </button>
          </td>
        </tr>
        <tr v-if="accounts.length === 0">
          <td :colspan="readonly ? 5 : 6" class="px-3 py-6 text-center text-black/40">
            No GL lines. Add at least one balanced debit/credit pair before posting.
          </td>
        </tr>
      </tbody>
      <tfoot class="border-t border-black/10 bg-zinc-50 font-medium">
        <tr>
          <td colspan="3" class="px-3 py-2 text-right">Totals</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(totalDebit) }}</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(totalCredit) }}</td>
          <td v-if="!readonly"></td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { VoucherAccountPayload } from "~/composables/api/types/voucher";

const { readonly = false } = defineProps<{ readonly?: boolean }>();

const accounts = inject<Ref<VoucherAccountPayload[]>>("accounts")!;

const { formatCurrency } = useFormatters();

// Chart-of-accounts async search shared across rows (one row edited at a time).
const accountSearch = ref("");
const { options: accountOptions, isSearching: isSearchingAccounts } = useServerSearch(
  "chart-accounts",
  accountSearch,
  {
    labelFn: (a: any) => `${a.account_code}${a.account_title ? " – " + a.account_title : ""}`,
    valueFn: (a: any) => a.account_code,
  },
);

function accountLabel(line: any): string {
  if (!line.account_code) return "";
  return `${line.account_code}${line.account_title ? " – " + line.account_title : ""}`;
}

function onAccountSelect(index: number, code: string | null) {
  const line = accounts.value[index] as any;
  if (!line) return;
  line.account_code = code;
  const opt = accountOptions.value.find((o) => String(o.value) === String(code));
  // Cache the title on the line so the trigger keeps showing the full label.
  line.account_title = opt ? opt.label.split(" – ")[1] ?? "" : line.account_title;
}

function addLine() {
  accounts.value = [
    ...accounts.value,
    { account_code: null, particulars: "", debit: 0, credit: 0 },
  ];
}

function removeLine(index: number) {
  const updated = [...accounts.value];
  updated.splice(index, 1);
  accounts.value = updated;
}

const round2 = (n: number) => Math.round(n * 100) / 100;
const totalDebit = computed(() =>
  round2(accounts.value.reduce((s, l) => s + (Number(l.debit) || 0), 0)),
);
const totalCredit = computed(() =>
  round2(accounts.value.reduce((s, l) => s + (Number(l.credit) || 0), 0)),
);
const isBalanced = computed(
  () => totalDebit.value > 0 && totalDebit.value === totalCredit.value,
);
</script>
