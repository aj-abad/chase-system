import type { RowData } from "@tanstack/vue-table";
import type { MultiSelectOption } from "~/components/UI/MultiSelect.vue";

/**
 * Global augmentation of TanStack Vue Table's `ColumnMeta` so column defs can
 * carry presentation hints consumed by our table wrappers.
 *
 * Fields from UIDataTable (client-side, maintenance):
 *   - type, filterable, filterOptions
 *
 * Fields from UIServerDataTable (server-paginated transaction lists):
 *   - thClass, tdClass, label
 */
declare module "@tanstack/vue-table" {
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  interface ColumnMeta<TData extends RowData, TValue> {
    // UIDataTable (maintenance) meta
    type?: "boolean";
    filterable?: boolean;
    filterOptions?: MultiSelectOption[];

    // UIServerDataTable meta
    /**
     * Extra classes applied to the `<th>` for this column.
     * Width utilities (`w-[Nch]`, `w-N`, etc.) are stripped at render time
     * and lifted into `column.size` so the grid template owns column width.
     */
    thClass?: string;
    /** Extra classes applied to each `<td>` for this column. Same width-class lifting as `thClass`. */
    tdClass?: string;
    /** Human-readable label used in the Columns menu when `header` is a render fn. */
    label?: string;
  }
}
