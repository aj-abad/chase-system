import { netCostByUom, servicingPrice, supplierCostByUom, uomConversion } from "~/utils/itemCosting";
import { availableUoms } from "~/utils/uom";

/**
 * Config-driven line-item table. One `<SharedLineItemTable :config>` renders the
 * item-selection grid for every transactional module; each module supplies a
 * config describing its columns, field names, and a few behaviour flags.
 *
 * Field names are preserved verbatim per module so no payload/back-end change is
 * required. Save mapping still lives in each module's Actions component, which
 * whitelists fields — so extra props the table stashes on a line (e.g. `item`)
 * never reach the API.
 */

export type LineColType =
  | "index" // synthetic row number
  | "item" // searchable item select / readonly text
  | "uom" // SharedSelectUnit dropdown / readonly text
  | "qty" // integer-ish numeric input
  | "number" // currency-valued numeric input (price/cost)
  | "percent" // discount percentage (0-100)
  | "select" // fixed-option dropdown (e.g. return type)
  | "text" // free-text input (e.g. stock-adjustment type)
  | "currency"; // read-only computed/stored money cell

export interface LineCol {
  /** Field on the line object. `index` uses a synthetic key. */
  key: string;
  header: string;
  type: LineColType;
  /** Tailwind width class applied to the header cell. */
  width?: string;
  align?: "left" | "right" | "center";
  /** Percent cap for `percent` columns. */
  max?: number;
  /**
   * Lower bound for `qty`/`number`/`percent` inputs. Defaults to 0; pass `null`
   * to remove the bound so signed values can be typed (e.g. stock-adjustment qty).
   */
  min?: number | null;
  /** Options for `select` columns. */
  options?: { value: string; label: string }[];
  /** Format hint for `text` columns (e.g. the expiry date's shape). */
  placeholder?: string;
  /** Footer aggregate. */
  total?: "sum";
  totalFormat?: "qty" | "currency";
  /** Derived display/total value; when absent the stored `key` is read. */
  compute?: (line: Record<string, any>) => number;
}

export interface LineItemTableConfig {
  title: string;
  columns: LineCol[];
  itemSearch?: {
    /** Pass the document's supplier_id to the item search. */
    supplierFilter?: boolean;
    /** Dim no-stock options in the item dropdown (sales only). */
    dimNoStock?: boolean;
  };
  /** `customer` => fetch price on item/uom change; `manual` => run `recalc`. */
  pricing: "customer" | "manual";
  /** Manual recompute of derived line fields (SR/DM). Omit for compute-only (PO). */
  recalc?: (line: Record<string, any>) => void;
  /**
   * Seed the line's price/cost from the picked item (manual pricing only; the
   * customer-priced configs fetch from the server instead). Runs on item pick
   * and on a UOM change, before `recalc`, and the operator may overwrite the
   * result — the same as legacy filling the field when an item was chosen.
   * `form` is the document header, for seeds that depend on it (price level).
   */
  seedFromItem?: (line: Record<string, any>, item: Record<string, any>, form: Record<string, any>) => void;
  /** Advisory on-hand warning on qty/uom change (sales). */
  stockWarning?: boolean;
  addMode: "search-then-add" | "blank";
  /** Disable Add until a customer is chosen (sales). */
  addGuard?: "customer" | "supplier";
  /** Blank-row factory for `blank` add mode (PO/SR/DM). */
  blankLine?: () => Record<string, any>;
  /** New-line factory from a picked item for `search-then-add` mode (sales). */
  lineFromItem?: (item: Record<string, any>) => Record<string, any>;
  /** Empty-state copy. */
  emptyEditable?: string;
  emptyReadonly?: string;
}

const DISCOUNT_KEYS = [
  "discount_1",
  "discount_2",
  "discount_3",
  "discount_4",
  "discount_5",
] as const;

function round2(n: number): number {
  return Math.round(n * 100) / 100;
}

function applyDiscounts(base: number, line: Record<string, any>): number {
  let net = base;
  for (const d of DISCOUNT_KEYS) {
    const pct = Number(line[d]) || 0;
    if (pct > 0) net *= 1 - pct / 100;
  }
  net -= Number(line.discount_additional) || 0;
  return round2(Math.max(0, net));
}

// --- Shared column fragments --------------------------------------------------

const indexCol: LineCol = { key: "__index", header: "#", type: "index", width: "w-10", align: "right" };
const itemCol: LineCol = { key: "item", header: "Item", type: "item" };
const uomCol: LineCol = { key: "uom", header: "Unit", type: "uom", width: "w-[6ch]" };

function discountCols(width = "w-[8ch]"): LineCol[] {
  return [1, 2, 3].map((n) => ({
    key: `discount_${n}`,
    header: `D${n}%`,
    type: "percent" as const,
    width,
    align: "right" as const,
    max: 100,
  }));
}

// --- Sales (order-slip / sales-invoice) --------------------------------------

const salesColumns: LineCol[] = [
  indexCol,
  itemCol,
  uomCol,
  { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty" },
  { key: "price", header: "Price (₱)", type: "number", width: "w-[14ch]", align: "right" },
  ...discountCols("w-[10ch]"),
  { key: "amount", header: "Amount", type: "currency", width: "w-[14ch]", align: "right", total: "sum", totalFormat: "currency" },
  { key: "gross", header: "Net", type: "currency", width: "w-[14ch]", align: "right", total: "sum", totalFormat: "currency" },
];

function salesLineFromItem(item: Record<string, any>): Record<string, any> {
  return {
    item_id: item.id,
    item_code: item.code ?? "",
    item_description: item.description ?? item.short_description ?? "",
    item,
    uom: availableUoms(item)[0] ?? "PC",
    qty: 1,
    price: 0,
    discount_1: 0,
    discount_2: 0,
    discount_3: 0,
    discount_4: 0,
    discount_5: 0,
    discount_additional: 0,
    discount_charge: null,
    amount: 0,
    gross: 0,
    vat: 0,
  };
}

// Who shoulders the line discount (legacy DISCTAG). Sales-invoice only: order
// slips have no charge-to concept, so this is not folded into salesColumns.
const chargeToCol: LineCol = {
  key: "discount_charge",
  header: "Charge To",
  type: "select",
  width: "w-[13ch]",
  align: "center",
  options: [
    { value: "INHOUSE", label: "In-House" },
    { value: "SUPPLIER", label: "Supplier" },
  ],
};

export const orderSlipLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: salesColumns,
  itemSearch: { dimNoStock: true },
  pricing: "customer",
  stockWarning: true,
  addMode: "search-then-add",
  addGuard: "customer",
  lineFromItem: salesLineFromItem,
  emptyEditable: 'No line items. Click "Add Item" to begin.',
  emptyReadonly: "There are no line items for this order slip.",
};

export const salesInvoiceLineConfig: LineItemTableConfig = {
  ...orderSlipLineConfig,
  columns: [...salesColumns, chargeToCol],
  emptyReadonly: "There are no line items for this sales invoice.",
};

// --- Purchase Order ----------------------------------------------------------

// Unit cost is per ENTERED unit (the case cost on a CS line), so the amount is
// qty × cost — no conversion factor. Mirrors PurchaseOrderController::buildLines.
const poAmount = (l: Record<string, any>) => (Number(l.qty) || 0) * (Number(l.po_unit_cost) || 0);

export const purchaseOrderLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "qty", header: "Quantity", type: "qty", width: "w-[14ch]", align: "right", total: "sum", totalFormat: "qty" },
    { key: "po_unit_cost", header: "Unit Cost (₱)", type: "number", width: "w-[17ch]", align: "right" },
    { key: "amount", header: "Amount", type: "currency", width: "w-[16ch]", align: "right", total: "sum", totalFormat: "currency", compute: poAmount },
  ],
  itemSearch: { supplierFilter: true },
  pricing: "manual",
  seedFromItem: (line, item) => {
    line.conversion = uomConversion(item, line.uom) || 1;
    const cost = supplierCostByUom(item, line.uom);
    if (cost > 0) line.po_unit_cost = cost;
  },
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 0,
    uom: "PC",
    conversion: 1,
    po_unit_cost: 0,
    supplier_id: null,
  }),
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

// --- Stock Receiving ---------------------------------------------------------

function srRecalc(line: Record<string, any>): void {
  // Resolve the CS/WH conversion from the picked item so the displayed gross
  // matches what the server stores (it re-resolves conversion authoritatively
  // and rejects a unit with no conversion). PC is always 1.
  if (line.item) {
    line.conversion =
      line.uom === "CS"
        ? Number(line.item.case_conversion) || 0
        : line.uom === "WH"
          ? Number(line.item.whole_conversion) || 0
          : 1;
  }
  // Cost is per ENTERED unit (copied as-is from the PO), so gross is qty × cost;
  // the conversion above is for the piece count only.
  const gross = (Number(line.qty) || 0) * (Number(line.rr_unit_cost) || 0);
  line.rr_gross_cost = round2(gross);
  line.rr_item_cost = applyDiscounts(gross, line);
  line.net_cost = line.rr_item_cost;
}

export const stockReceivingLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty" },
    { key: "rr_unit_cost", header: "Unit Cost (₱)", type: "number", width: "w-[17ch]", align: "right" },
    ...discountCols(),
    { key: "rr_gross_cost", header: "Gross", type: "currency", width: "w-[14ch]", align: "right", total: "sum", totalFormat: "currency" },
    {
      key: "rr_item_cost",
      header: "Net Cost",
      type: "currency",
      width: "w-[14ch]",
      align: "right",
      total: "sum",
      totalFormat: "currency",
      compute: (l) => Number(l.rr_item_cost ?? l.net_cost) || 0,
    },
  ],
  itemSearch: { supplierFilter: true },
  pricing: "manual",
  seedFromItem: (line, item) => {
    const cost = supplierCostByUom(item, line.uom);
    if (cost > 0) line.rr_unit_cost = cost;
  },
  recalc: srRecalc,
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 0,
    uom: "PC",
    conversion: 1,
    rr_unit_cost: 0,
    rr_gross_cost: 0,
    rr_item_cost: 0,
    net_cost: 0,
    discount_1: 0,
    discount_2: 0,
    discount_3: 0,
    discount_4: 0,
    discount_5: 0,
    discount_additional: 0,
    supplier_id: null,
    location: null,
  }),
  emptyEditable: "No items. Add manually or load from a P.O.",
  emptyReadonly: "No items.",
};

// --- Damage Memo -------------------------------------------------------------

// Price is per ENTERED unit — a return to supplier is credited at the net cost
// of what was entered (the case's net cost on a CS line) — so the base is
// qty × price. Mirrors DamageMemoController::buildLines.
function dmAmount(line: Record<string, any>): number {
  const base = (Number(line.qty) || 0) * (Number(line.price) || 0);
  return applyDiscounts(base, line);
}

function dmRecalc(line: Record<string, any>): void {
  line.amount = dmAmount(line);
}

export const damageMemoLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty" },
    { key: "price", header: "Price (₱)", type: "number", width: "w-[14ch]", align: "right" },
    ...discountCols(),
    {
      key: "return_type",
      header: "Return Type",
      type: "select",
      width: "w-[14ch]",
      align: "center",
      options: [
        { value: "GOOD", label: "GOOD" },
        { value: "B.O.", label: "Bad Order" },
        { value: "LOOSE", label: "LOOSE" },
      ],
    },
    {
      key: "amount",
      header: "Amount",
      type: "currency",
      width: "w-[14ch]",
      align: "right",
      total: "sum",
      totalFormat: "currency",
      compute: (l) => Number(l.amount ?? dmAmount(l)) || 0,
    },
  ],
  itemSearch: { supplierFilter: true },
  pricing: "manual",
  seedFromItem: (line, item) => {
    line.conversion = uomConversion(item, line.uom) || 1;
    const cost = netCostByUom(item, line.uom);
    if (cost > 0) line.price = cost;
  },
  recalc: dmRecalc,
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 0,
    uom: "PC",
    conversion: 1,
    price: 0,
    return_type: "B.O.",
    discount_1: 0,
    discount_2: 0,
    discount_3: 0,
    discount_4: 0,
    discount_5: 0,
    discount_additional: 0,
    amount: 0,
  }),
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

// --- Location Transfer -------------------------------------------------------
// A location-only stock move: stock leaves `from_location` and enters
// `to_location` (total on-hand unchanged). Lines carry no pricing/discounts —
// just item, unit, quantity, and conversion.

export const locationTransferLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty" },
    { key: "conversion", header: "Conversion", type: "qty", width: "w-[12ch]", align: "right" },
  ],
  pricing: "manual",
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 0,
    uom: "PC",
    conversion: 1,
  }),
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

// --- Transfer In / Transfer Out / Misc Stock In / Misc Stock Out -------------
// Plain quantity-only stock moves: item, unit, quantity, conversion. No pricing
// or discounts. The header `location` (+ direction) drives the stock column.
const stockMoveColumns: LineCol[] = [
  indexCol,
  itemCol,
  uomCol,
  { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty" },
  { key: "conversion", header: "Conversion", type: "qty", width: "w-[12ch]", align: "right" },
];

const stockMoveBlankLine = () => ({
  item_id: null,
  item_code: "",
  item_description: "",
  qty: 0,
  uom: "PC",
  conversion: 1,
});

export const transferInLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: stockMoveColumns,
  pricing: "manual",
  addMode: "blank",
  blankLine: stockMoveBlankLine,
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

export const transferOutLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: stockMoveColumns,
  pricing: "manual",
  addMode: "blank",
  blankLine: stockMoveBlankLine,
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

export const miscStockInLineConfig: LineItemTableConfig = {
  title: "Stock In Items",
  columns: stockMoveColumns,
  pricing: "manual",
  addMode: "blank",
  blankLine: stockMoveBlankLine,
  emptyEditable: "No stock in items.",
  emptyReadonly: "No stock in items.",
};

export const miscStockOutLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: stockMoveColumns,
  pricing: "manual",
  addMode: "blank",
  blankLine: stockMoveBlankLine,
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

// --- Physical Inventory ------------------------------------------------------
// Post OVERWRITES the header-location stock to the counted value and snapshots
// the pre-count on-hand as `system_qty`. `system_qty`/`variance` are read-only
// point-in-time figures (rendered via compute); the user edits `counted_qty` /
// `final_count` on an OPEN doc.
const piVariance = (l: Record<string, any>): number =>
  (Number(l.counted_qty) || 0) - (Number(l.system_qty) || 0);

export const physicalInventoryLineConfig: LineItemTableConfig = {
  title: "Inventory Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "system_qty", header: "System Qty", type: "qty", width: "w-[12ch]", align: "right", compute: (l) => Number(l.system_qty) || 0 },
    { key: "counted_qty", header: "Counted Qty", type: "qty", width: "w-[12ch]", align: "right" },
    { key: "variance", header: "Variance", type: "qty", width: "w-[12ch]", align: "right", compute: piVariance },
    { key: "final_count", header: "Final Count", type: "qty", width: "w-[12ch]", align: "right" },
  ],
  pricing: "manual",
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    uom: "PC",
    conversion: 1,
    system_qty: 0,
    counted_qty: 0,
    variance: 0,
    final_count: 0,
  }),
  emptyEditable: "No inventory items.",
  emptyReadonly: "No inventory items.",
};

// --- Stock Adjustment --------------------------------------------------------
// A signed inventory correction: each line's qty carries the direction and is
// applied to that line's OWN `location` column on post. Per-line location +
// adjustment type, no pricing.
export const stockAdjustmentLineConfig: LineItemTableConfig = {
  title: "Line Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    // Signed correction: qty carries the direction, so the input has no lower bound.
    { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty", min: null },
    { key: "conversion", header: "Conversion", type: "qty", width: "w-[10ch]", align: "right" },
    {
      key: "location",
      header: "Location",
      type: "select",
      width: "w-[14ch]",
      align: "center",
      options: [
        { value: "STOCKROOM", label: "STOCKROOM" },
        { value: "SELLING AREA", label: "SELLING AREA" },
        { value: "BAD ORDER", label: "BAD ORDER" },
      ],
    },
    // Free-text label — legacy stored a coded ADJCODE/ADJDESC but the canonical
    // column is an unused descriptive varchar(20); no controlled vocab exists.
    {
      key: "adjustment_type",
      header: "Adj. Type",
      type: "text",
      width: "w-[16ch]",
      align: "left",
    },
  ],
  pricing: "manual",
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 0,
    uom: "PC",
    conversion: 1,
    location: "STOCKROOM",
    adjustment_type: "",
    remarks: "",
  }),
  emptyEditable: "No items.",
  emptyReadonly: "No items.",
};

// --- Van Loading -------------------------------------------------------------
// Consignment van load: lines carry manually-entered van prices/costs (no
// customer price matrix). `van_invoice_price`/`van_invoice_cost` are derived
// qty × unit, mirroring the legacy van-booking math + the server recompute.
function vanRecalc(line: Record<string, any>): void {
  const qty = Number(line.qty) || 0;
  line.van_invoice_price = round2(qty * (Number(line.van_unit_price) || 0));
  line.van_invoice_cost = round2(qty * (Number(line.van_unit_cost) || 0));
}

export const vanLoadingLineConfig: LineItemTableConfig = {
  title: "Loading Items",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "qty", header: "Quantity", type: "qty", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "qty" },
    { key: "van_unit_price", header: "Van Price (₱)", type: "number", width: "w-[17ch]", align: "right" },
    {
      key: "van_invoice_price",
      header: "Invoice Price",
      type: "currency",
      width: "w-[14ch]",
      align: "right",
      total: "sum",
      totalFormat: "currency",
      compute: (l) => Number(l.van_invoice_price ?? (Number(l.qty) || 0) * (Number(l.van_unit_price) || 0)) || 0,
    },
    { key: "van_unit_cost", header: "Van Cost (₱)", type: "number", width: "w-[16ch]", align: "right" },
  ],
  pricing: "manual",
  recalc: vanRecalc,
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 0,
    uom: "PC",
    conversion: 1,
    van_unit_price: 0,
    van_invoice_price: 0,
    van_unit_cost: 0,
    van_invoice_cost: 0,
  }),
  emptyEditable: 'No items. Click "Add Item" to begin.',
  emptyReadonly: "There are no loading items for this van.",
};

// --- Servicing Order (supplier consignment + commission) ---------------------
// A consignment sale: company sells supplier goods to a customer and keeps a
// per-line service charge (commission). amount = qty × price, price being per
// ENTERED unit (the case figure on a CS line); the service charge is
// %-of-gross (svc_code 1), a flat amount (2), or none (0). Total billed
// = amount + service_amount; the header summary splits supplier_owes vs
// company_keeps.
function svcRecalc(line: Record<string, any>): void {
  if (line.item) {
    line.conversion =
      line.uom === "CS"
        ? Number(line.item.case_conversion) || 0
        : line.uom === "WH"
          ? Number(line.item.whole_conversion) || 0
          : 1;
  }
  const amount = round2((Number(line.qty) || 0) * (Number(line.price) || 0));
  line.amount = amount;
  const gross = applyDiscounts(amount, line);
  line.gross = gross;
  line.service_amount = serviceCharge(line, gross);
}

/**
 * Service charge for a servicing line. Mirrors the server's canonical
 * SalesCalculationService::serviceCharge() — keep the four modes in step.
 *
 * Mode 3 (per qty) reuses `svc_flat_amount` as a per-unit rate and multiplies
 * by the ENTERED quantity, not the piece count: legacy charged per case when a
 * case was entered.
 */
function serviceCharge(line: Record<string, any>, gross: number): number {
  switch (Number(line.svc_code) || 0) {
    case 1:
      return round2(gross * ((Number(line.svc_percentage) || 0) / 100));
    case 2:
      return round2(Number(line.svc_flat_amount) || 0);
    case 3:
      return round2((Number(line.svc_flat_amount) || 0) * (Number(line.qty) || 0));
    default:
      return 0;
  }
}

export const servicingOrderLineConfig: LineItemTableConfig = {
  title: "Servicing Items",
  itemSearch: { supplierFilter: true },
  addGuard: "supplier",
  columns: [
    indexCol,
    itemCol,
    uomCol,
    { key: "qty", header: "Quantity", type: "qty", width: "w-[10ch]", align: "right", total: "sum", totalFormat: "qty" },
    { key: "price", header: "Price (₱)", type: "number", width: "w-[13ch]", align: "right" },
    {
      key: "svc_code",
      header: "Svc",
      type: "select",
      width: "w-[9ch]",
      align: "center",
      options: [
        { value: "0", label: "None" },
        { value: "1", label: "%" },
        { value: "2", label: "Flat" },
        { value: "3", label: "Per Qty" },
      ],
    },
    { key: "svc_percentage", header: "Svc %", type: "percent", width: "w-[8ch]", align: "right", max: 100 },
    { key: "svc_flat_amount", header: "Svc Flat (₱)", type: "number", width: "w-[16ch]", align: "right" },
    { key: "service_amount", header: "Svc Amt", type: "currency", width: "w-[12ch]", align: "right", total: "sum", totalFormat: "currency", compute: (l) => Number(l.service_amount) || 0 },
    ...discountCols(),
    { key: "amount", header: "Amount", type: "currency", width: "w-[13ch]", align: "right", total: "sum", totalFormat: "currency", compute: (l) => Number(l.amount) || 0 },
    { key: "gross", header: "Net", type: "currency", width: "w-[13ch]", align: "right", total: "sum", totalFormat: "currency", compute: (l) => Number(l.gross) || 0 },
    // Traceability. Free text rather than dedicated widgets: they are filled on
    // a minority of lines, and the server validates the date.
    { key: "serial_no", header: "Serial No.", type: "text", width: "w-[16ch]" },
    { key: "lot_no", header: "Lot No.", type: "text", width: "w-[14ch]" },
    { key: "expiry", header: "Expiry", type: "text", width: "w-[13ch]", placeholder: "YYYY-MM-DD" },
  ],
  pricing: "manual",
  // Price level 0 = supplier net cost, 1–7 = that customer price level.
  seedFromItem: (line, item, form) => {
    const price = servicingPrice(item, line.uom, Number(form.price_level) || 0);
    if (price > 0) line.price = price;
  },
  recalc: svcRecalc,
  addMode: "blank",
  blankLine: () => ({
    item_id: null,
    item_code: "",
    item_description: "",
    qty: 1,
    uom: "PC",
    conversion: 1,
    price: 0,
    svc_code: "1",
    svc_percentage: 5,
    svc_flat_amount: 0,
    service_amount: 0,
    amount: 0,
    gross: 0,
    discount_1: 0,
    discount_2: 0,
    discount_3: 0,
    discount_4: 0,
    discount_5: 0,
    discount_additional: 0,
    serial_no: "",
    lot_no: "",
    expiry: "",
  }),
  emptyEditable: 'No items. Click "Add Item" to begin.',
  emptyReadonly: "There are no servicing items for this order.",
};
