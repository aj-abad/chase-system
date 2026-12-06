<template>
  <div class="px-6 h-screen flex flex-col pb-2">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/reports" class="text-sm text-black/40 hover:text-black/60 font-medium"
          >Reports</NuxtLink
        >
        <span class="text-black/20 text-sm pointer-events-none" aria-hidden="true">/</span>
        <h1 class="font-semibold">{{ def?.title || "Report" }}</h1>
      </div>
    </header>

    <p
      v-if="meta?.note"
      class="mb-2 shrink-0 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
      {{ meta.note }}
    </p>

    <p
      v-if="truncationNote"
      class="mb-2 shrink-0 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
      {{ truncationNote }}
    </p>

    <div v-if="registryLoading" class="text-sm text-black/40 p-4">Loading report…</div>
    <div v-else-if="!def" class="text-sm text-black/50 p-4">
      Report “{{ slug }}” was not found.
      <NuxtLink to="/reports" class="underline">Back to reports</NuxtLink>.
    </div>

    <UIServerDataTable
      v-else
      v-model:params="params"
      :table-id="`report-${slug}`"
      total-label="rows"
      :columns="columns"
      :rows="displayRows"
      :get-row-id="(row) => row.__id"
      :row-class="sectionRowClass"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      readonly>
      <template #toolbar>
        <ReportFilters :filters="def.filters" v-model:params="params" />
      </template>
      <template #empty>No data for this report and filter set.</template>
    </UIServerDataTable>

    <ReportSummaryBar
      v-if="def"
      :totals="totalsEntries"
      :disabled="!records.length"
      @export="exportReport" />
  </div>
</template>

<script setup lang="ts">
import type { ColumnDef } from "@tanstack/vue-table";
import type { ReportColumn, ReportDefinition } from "~/composables/api/queries/useReports";
import { interleaveSections, type SectionRow } from "~/composables/useReportSections";

const route = useRoute();
const slug = computed(() => route.params.slug as string);

// URL-synced param bag — a superset across every report's filter vocabulary.
// Keys absent here are dropped on refresh, so paging lives in the bag too.
const params = useUrlSyncedParams({
  page: 1,
  per_page: 100,
  start_date: "",
  end_date: "",
  as_of_date: "",
  status: "",
  pay_status: "",
  supplier_id: "",
  customer_id: "",
  department_id: "",
  customer_group_id: "",
  salesman_id: "",
  item_id: "",
  area_code: "",
  area: "",
  customer_type_id: "",
  doc_type: "",
  max_qty: "",
  max_amount: "",
  customer_code: "",
  location: "",
  limit: "",
  price_level: "",
  stocks: "",
  discount_charge: "",
  // P4.2 report options (declared per-report as `select` filters in the registry)
  group_by: "",
  order_by: "",
  metric: "",
  vat: "",
  variance_only: false,
  include_inactive: false,
  sort_by: "",
  sort_direction: "",
});

const { data: registry, isLoading: registryLoading } = useReportsRegistry();
const def = computed<ReportDefinition | undefined>(() =>
  registry.value?.find((d) => d.slug === slug.value),
);

const { data, isLoading, isFetching } = useReportData(
  slug,
  params,
  computed(() => !!def.value),
);

const records = computed(() => data.value?.data ?? []);
const meta = computed(() => data.value?.meta);

// A sectioned report (meta.sections) renders group headers and subtotal rows
// between its data rows; a flat one renders the rows as they are. Each display
// row gets a stable id so the table can key it (aggregate rows have no `id`).
const displayRows = computed<SectionRow[]>(() =>
  interleaveSections(
    records.value,
    meta.value?.sections ?? [],
    (row, key) => {
      const col = visibleColumns.value.find((c) => c.key === key) ?? allColumns.value.find((c) => c.key === key);
      const text = formatCell(col ?? { key, label: key }, row[key], 0);
      return text === "—" ? "" : text;
    },
    subtotalLabelColumn.value,
  ),
);

function sectionRowClass(row: SectionRow) {
  if (row.__section !== undefined) return "bg-black/4 hover:bg-black/4";
  if (row.__subtotal !== undefined) return "font-semibold bg-black/2 hover:bg-black/2";
  return "";
}

// Server paging window, in the shape UIServerDataTable's footer expects.
const pagination = computed(() =>
  meta.value
    ? {
        currentPage: meta.value.page,
        lastPage: meta.value.last_page,
        perPage: meta.value.per_page,
        total: meta.value.total,
        from: meta.value.from,
        to: meta.value.to,
      }
    : null,
);

// A capped run is not a complete one, and used to be indistinguishable from
// one. `truncated` covers both flavours of cap: a report's deliberate Top-N,
// and the safety limit that bounds an export.
const truncationNote = computed(() => {
  if (!meta.value?.truncated) return null;
  const cap = meta.value.total.toLocaleString();
  const matched = meta.value.matched.toLocaleString();
  return `This report is capped at ${cap} rows; ${matched} match the current filters. Narrow the filters to see the rest.`;
});

// Switching reports without remounting (slug → slug) would otherwise carry the
// old report's page number into the new one.
watch(slug, () => {
  params.value = { ...params.value, page: 1 };
});

const { formatCurrency, formatNumber, formatDate, formatPercentage } = useFormatters();

const RIGHT = new Set(["currency", "number", "percent"]);

// Export opens the report's export endpoint with the active filter set
// (serialized exactly like useReportData) — the browser downloads the file.
// The paging params are left out: an export is the whole result set, not the
// page on screen (the endpoint ignores them either way).
function exportReport(format: "pdf" | "xlsx" | "csv") {
  const qs = new URLSearchParams();
  for (const [key, value] of Object.entries(params.value)) {
    if (key === "page" || key === "per_page") continue;
    if (value === "" || value === null || value === undefined) continue;
    if (Array.isArray(value)) {
      if (value.length) qs.set(key, value.join(","));
    } else if (typeof value === "boolean") {
      if (value) qs.set(key, "1");
    } else {
      qs.set(key, String(value));
    }
  }
  qs.set("format", format);
  const backendUrl = useRuntimeConfig().public.backendUrl;
  window.open(`${backendUrl}/api/reports/${slug.value}/export?${qs.toString()}`, "_blank");
}

function formatCell(col: ReportColumn, value: any, rowIndex: number): string {
  if (col.format === "index") return String(rowIndex + 1);
  if (value === null || value === undefined || value === "") return "—";
  switch (col.format) {
    case "currency":
      return formatCurrency(value);
    case "percent":
      return formatPercentage(value);
    case "date":
      return formatDate(value);
    case "number":
      return formatNumber(value);
    default:
      return String(value);
  }
}

// Columns come from the runtime response (meta.columns) when present — so the
// metric/VAT option projection re-shapes the on-screen table to match the export
// — falling back to the static definition. A sectioned dimension's column is
// hidden: its group header carries the value. Report rows arrive pre-ordered,
// so no client sorting; cells render through ColumnDef.cell (the table
// flexRenders it).
const allColumns = computed<ReportColumn[]>(
  () => (meta.value?.columns ?? def.value?.columns ?? []) as ReportColumn[],
);
const visibleColumns = computed(() => allColumns.value.filter((c) => !c.section));

// The subtotal row's label sits in the first non-numeric visible column.
const subtotalLabelColumn = computed(
  () => visibleColumns.value.find((c) => !RIGHT.has(c.format ?? "") && c.format !== "index")?.key ?? null,
);

const columns = computed<ColumnDef<Record<string, any>, any>[]>(() =>
  visibleColumns.value.map((col) => {
    const td: string[] = [];
    const th: string[] = [];
    if (col.width) {
      td.push(`w-[${col.width}]`);
      th.push(`w-[${col.width}]`);
    }
    if (RIGHT.has(col.format ?? "")) {
      td.push("text-right tabular-nums");
      th.push("text-right!");
    }
    if (col.format === "mono") td.push("font-mono");
    if (col.format === "index") {
      td.push("w-[5ch] text-black/40 tabular-nums");
      th.push("w-[5ch]");
    }

    return {
      id: col.key,
      accessorKey: col.key,
      header: col.label,
      enableSorting: false,
      meta: { tdClass: td.join(" "), thClass: th.join(" ") },
      cell: ({ getValue, row }: any) => {
        const original = row.original as SectionRow;
        // A subtotal row shows its label as text and only the totalled figures.
        if (original.__subtotal !== undefined) {
          if (col.key === subtotalLabelColumn.value) return original.__subtotal;
          const v = getValue();
          return v === undefined || v === null || !(meta.value?.totals && col.key in meta.value.totals)
            ? ""
            : formatCell(col, v, row.index);
        }
        return formatCell(col, getValue(), row.index);
      },
    };
  }),
);

// Totals (sums returned in meta.totals), labelled + formatted from the column
// set; rendered by the ReportSummaryBar island below the table.
const totalsEntries = computed(() => {
  const totals = meta.value?.totals ?? {};
  return Object.entries(totals).map(([key, value]) => {
    const col = def.value?.columns.find((c) => c.key === key);
    return {
      key,
      value: value as number,
      label: col?.label ?? key,
      format: col?.format,
    };
  });
});
</script>
