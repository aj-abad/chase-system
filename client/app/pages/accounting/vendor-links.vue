<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/accounting/vouchers" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Vouchers
        </NuxtLink>
        <span class="text-black/20 text-sm pointer-events-none" aria-hidden="true">/</span>
        <h1 class="font-semibold">Vendor ↔ Supplier Links</h1>
      </div>
      <UIButton
        v-if="(data?.counts.suggested ?? 0) > 0"
        size="sm"
        :disabled="autoLinking"
        @click="runAutoLink">
        <template #prepend><PhMagicWand weight="bold" /></template>
        <span class="text-xs">
          {{ autoLinking ? "Linking..." : `Auto-link ${data?.counts.suggested} exact matches` }}
        </span>
      </UIButton>
    </header>

    <p class="text-xs text-black/50 mb-3 max-w-3xl shrink-0">
      Map each AP vendor to its RMS supplier. Vouchers are vendor-keyed; this crosswalk lets
      supplier-side AP views resolve. Exact name matches can be auto-linked; the rest are picked
      manually.
    </p>

    <div class="flex items-center gap-3 mb-3 shrink-0">
      <UIInput
        v-model="search"
        sr-only
        label="Search"
        placeholder="Search vendor name or code..."
        container-class="w-72"
        class="bg-white text-xs" />
      <div class="w-40">
        <UISelect
          v-model="status"
          label="Status"
          sr-only
          :options="[
            { value: 'all', label: 'All' },
            { value: 'unlinked', label: 'Unlinked' },
            { value: 'linked', label: 'Linked' },
          ]" />
      </div>
      <span class="text-xs text-black/50 tabular-nums ml-auto">
        {{ data?.counts.linked ?? 0 }} / {{ data?.counts.total ?? 0 }} linked
      </span>
    </div>

    <UIScrollArea>
      <div class="overflow-visible rounded-lg border border-black/10 mb-8">
        <table class="w-full text-sm">
          <thead class="bg-zinc-50 text-left text-xs text-black/50">
            <tr>
              <th class="px-4 py-2 font-medium">Vendor</th>
              <th class="px-4 py-2 font-medium w-[14ch]">Code</th>
              <th class="px-4 py-2 font-medium">Supplier</th>
              <th class="px-4 py-2 font-medium w-[1%]"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="v in rows" :key="v.id" class="border-t border-black/5">
              <td class="px-4 py-2">{{ v.name }}</td>
              <td class="px-4 py-2 font-mono text-black/50">{{ v.vendor_code || "—" }}</td>
              <td class="px-4 py-2">
                <div v-if="v.supplier_id" class="flex items-center gap-2">
                  <PhLink class="text-emerald-600 shrink-0" />
                  <span>{{ v.supplier?.name }}</span>
                  <span v-if="v.supplier?.code" class="text-xs text-black/40 font-mono">
                    {{ v.supplier.code }}
                  </span>
                </div>
                <div v-else class="flex items-center gap-2">
                  <div class="w-72">
                    <UISearchableSelect
                      label="Supplier"
                      sr-only
                      :options="supplierOptions"
                      :model-value="null"
                      placeholder="Pick supplier..."
                      @update:model-value="(val) => link(v.id, val as number)" />
                  </div>
                  <button
                    v-if="v.suggested_supplier"
                    class="text-xs px-2 py-1 rounded bg-amber-50 text-amber-700 hover:bg-amber-100 whitespace-nowrap"
                    @click="link(v.id, v.suggested_supplier.id)">
                    Use: {{ v.suggested_supplier.name }}
                  </button>
                </div>
              </td>
              <td class="px-4 py-2">
                <button
                  v-if="v.supplier_id"
                  class="text-xs text-black/40 hover:text-red-600 whitespace-nowrap"
                  @click="link(v.id, null)">
                  Clear
                </button>
              </td>
            </tr>
            <tr v-if="!rows.length">
              <td colspan="4" class="px-4 py-10 text-center text-black/40">No vendors found.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhLink, PhMagicWand } from "@phosphor-icons/vue";
import { useQuery, useMutation, useQueryClient } from "@tanstack/vue-query";

interface VendorLink {
  id: number;
  name: string;
  vendor_code: string | null;
  supplier_id: number | null;
  supplier?: { id: number; name: string; code: string | null } | null;
  suggested_supplier: { id: number; name: string } | null;
}
interface LinksResponse {
  data: VendorLink[];
  counts: { total: number; linked: number; suggested: number };
}

const { $api, $toast } = useNuxtApp();
const qc = useQueryClient();

const search = ref("");
const status = ref("unlinked");
const debouncedSearch = refDebounced(search, 300);

const { data } = useQuery<LinksResponse>({
  queryKey: computed(() => ["vendor-links", debouncedSearch.value, status.value]),
  queryFn: () =>
    $api("/vendor-links", { query: { search: debouncedSearch.value, status: status.value } }),
});
const rows = computed(() => data.value?.data ?? []);

// Suppliers picker — medium dataset, fetched once, client-side searchable.
const { records: suppliers } = useLookup("suppliers", undefined, { perPage: 200 });
const supplierOptions = computed(() =>
  (suppliers.value ?? []).map((s: any) => ({
    value: s.id,
    label: s.code ? `${s.name} (${s.code})` : s.name,
  })),
);

const { mutateAsync: setSupplier } = useMutation({
  mutationFn: ({ id, supplierId }: { id: number; supplierId: number | null }) =>
    $api(`/vendors/${id}/supplier`, { method: "PUT", body: { supplier_id: supplierId } }),
  onSuccess: () => qc.invalidateQueries({ queryKey: ["vendor-links"] }),
});

async function link(id: number, supplierId: number | null) {
  await setSupplier({ id, supplierId });
}

const { mutateAsync: autoLinkMut, isPending: autoLinking } = useMutation({
  mutationFn: () => $api("/vendors/auto-link", { method: "POST" }),
  onSuccess: (res: any) => {
    qc.invalidateQueries({ queryKey: ["vendor-links"] });
    $toast.success(`Linked ${res.linked} vendors${res.ambiguous ? `, ${res.ambiguous} ambiguous skipped` : ""}.`);
  },
});

async function runAutoLink() {
  await autoLinkMut();
}
</script>
