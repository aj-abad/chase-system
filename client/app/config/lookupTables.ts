import type { SelectOption } from "~/components/UI/Select.vue";
import type { ColumnDef } from "@tanstack/vue-table";

type RowData = Record<string, any>;

function col(
  key: string,
  label: string,
  opts?: { boolean?: boolean; filterable?: boolean },
): ColumnDef<RowData, any> {
  const def: ColumnDef<RowData, any> = {
    accessorKey: key,
    header: label,
  };
  const meta: Record<string, any> = {};
  if (opts?.boolean) meta.type = "boolean";
  if (opts?.filterable) meta.filterable = true;
  if (Object.keys(meta).length > 0) def.meta = meta;
  return def;
}

export interface LookupField {
  key: string;
  label: string;
  type: "text" | "number" | "boolean" | "select";
  required?: boolean;
  maxlength?: number;
  step?: string;
  options?: SelectOption[];
  /** If set, this field's options are loaded from another lookup endpoint */
  optionsEndpoint?: string;
  optionsLabelKey?: string;
  optionsValueKey?: string;
  /**
   * The server issues this value (see `CodeGeneratorService`). Shown read-only
   * and never submitted — sending it would let the client claim a code.
   */
  generated?: boolean;
}

export interface LookupTableConfig {
  name: string;
  endpoint: string;
  columns: ColumnDef<RowData, any>[];
  fields: LookupField[];
  category: "customer" | "product" | "inventory" | "financial" | "organization" | "system" | "accounting";
  hidden?: boolean;
  /** View-only: the endpoint exposes index only (migrated accounting reference data). Hides create/edit/delete. */
  readonly?: boolean;
}

export const lookupTables: Record<string, LookupTableConfig> = {
  // ─── Customer Lookups ──────────────────────────────────────────────
  "customer-types": {
    name: "Customer Types",
    endpoint: "customer-types",
    category: "customer",
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
    ],
  },
  "customer-groups": {
    name: "Customer Groups",
    endpoint: "customer-groups",
    category: "customer",
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
    ],
  },
  areas: {
    name: "Areas",
    endpoint: "areas",
    category: "customer",
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 30 },
    ],
  },
  routes: {
    name: "Routes",
    endpoint: "routes",
    category: "customer",
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 30 },
    ],
  },

  // ─── Product Hierarchy ─────────────────────────────────────────────
  departments: {
    name: "Departments",
    endpoint: "departments",
    category: "product",
    // The legacy numeric code became the primary key, so `id` IS the code.
    columns: [col("id", "Code"), col("name", "Name"), col("tag", "Tag")],
    fields: [
      { key: "id", label: "Code", type: "number", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
      { key: "tag", label: "Tag", type: "text", maxlength: 5 },
    ],
  },
  classifications: {
    name: "Classifications",
    endpoint: "classifications",
    category: "product",
    // `legacy_code` is the business code here: an integer unique within the
    // parent department, not globally.
    columns: [
      col("department_name", "Department", { filterable: true }),
      col("legacy_code", "Code"),
      col("name", "Name"),
    ],
    fields: [
      {
        key: "department_id",
        label: "Department",
        type: "select",
        required: true,
        optionsEndpoint: "departments",
        optionsLabelKey: "name",
        optionsValueKey: "id",
      },
      { key: "legacy_code", label: "Code", type: "number", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
    ],
  },
  categories: {
    name: "Categories",
    endpoint: "categories",
    category: "product",
    columns: [
      col("classification_name", "Classification", { filterable: true }),
      col("legacy_code", "Code"),
      col("name", "Name"),
    ],
    fields: [
      {
        key: "classification_id",
        label: "Classification",
        type: "select",
        required: true,
        optionsEndpoint: "classifications",
        optionsLabelKey: "name",
        optionsValueKey: "id",
      },
      { key: "legacy_code", label: "Code", type: "number", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
    ],
  },
  "sub-categories": {
    name: "Sub Categories",
    endpoint: "sub-categories",
    category: "product",
    columns: [
      col("category_name", "Category", { filterable: true }),
      col("legacy_code", "Code"),
      col("name", "Name"),
    ],
    fields: [
      {
        key: "category_id",
        label: "Category",
        type: "select",
        required: true,
        optionsEndpoint: "categories",
        optionsLabelKey: "name",
        optionsValueKey: "id",
      },
      { key: "legacy_code", label: "Code", type: "number", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
    ],
  },

  // ─── Inventory & Operations ────────────────────────────────────────
  "units-of-measure": {
    name: "Units of Measure",
    endpoint: "units-of-measure",
    category: "inventory",
    // `code` here is the unit itself (PC, CS, BOX) — nothing to generate.
    columns: [col("code", "Unit"), col("conversion", "Conversion"), col("alt_description", "Alt Description")],
    fields: [
      { key: "code", label: "Unit", type: "text", required: true, maxlength: 6 },
      { key: "conversion", label: "Conversion Factor", type: "number", step: "0.01" },
      { key: "alt_description", label: "Alt Description", type: "text", maxlength: 10 },
    ],
  },
  "bad-order-types": {
    name: "Bad Order Types",
    endpoint: "bad-order-types",
    category: "inventory",
    // `code` here is the description itself (Breakage, Expired) — nothing to generate.
    columns: [col("code", "Description"), col("sms_code", "SMS Code")],
    fields: [
      { key: "code", label: "Description", type: "text", required: true, maxlength: 20 },
      { key: "sms_code", label: "SMS Code", type: "number" },
    ],
  },

  // ─── Organization ──────────────────────────────────────────────────
  branches: {
    name: "Branches",
    endpoint: "branches",
    category: "organization",
    columns: [col("code", "Code"), col("name", "Name"), col("phone_1", "Phone")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 40 },
      { key: "address_1", label: "Address Line 1", type: "text", maxlength: 40 },
      { key: "address_2", label: "Address Line 2", type: "text", maxlength: 40 },
      { key: "phone_1", label: "Phone 1", type: "text", maxlength: 15 },
      { key: "phone_2", label: "Phone 2", type: "text", maxlength: 15 },
    ],
  },
  vehicles: {
    name: "Vehicles",
    endpoint: "vehicles",
    category: "organization",
    hidden: true,
    columns: [col("code", "Code"), col("name", "Name"), col("capacity", "Capacity"), col("load", "Load")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 30 },
      { key: "capacity", label: "Capacity", type: "number", step: "0.01" },
      { key: "load", label: "Current Load", type: "number", step: "0.01" },
      { key: "tag", label: "Tag", type: "text", maxlength: 1 },
    ],
  },
  "salesman-groups": {
    name: "Salesman Groups",
    endpoint: "salesman-groups",
    category: "organization",
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 25 },
    ],
  },
  salesmen: {
    name: "Salesmen",
    endpoint: "salesmen",
    category: "organization",
    columns: [
      col("code", "Code"),
      col("name", "Name"),
      col("salesman_group_name", "Group", { filterable: true }),
      col("price_level", "Price Level", { filterable: true }),
      col("commission", "Commission"),
      col("is_active", "Active", { filterable: true }),
    ],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 30 },
      {
        key: "salesman_group_id",
        label: "Group",
        type: "select",
        optionsEndpoint: "salesman-groups",
        optionsLabelKey: "name",
        optionsValueKey: "id",
      },
      { key: "price_level", label: "Price Level", type: "number" },
      { key: "type", label: "Type", type: "text", maxlength: 4 },
      { key: "nature", label: "Nature", type: "text", maxlength: 20 },
      { key: "commission", label: "Commission %", type: "number", step: "0.01" },
      { key: "quota", label: "Quota", type: "number", step: "0.01" },
      { key: "is_active", label: "Active", type: "boolean" },
    ],
  },
  "salesman-phones": {
    name: "Salesman Phones",
    endpoint: "salesman-phones",
    category: "organization",
    columns: [
      col("phone", "Phone"),
      col("salesman_name", "Salesman"),
      col("label", "Label"),
      col("is_active", "Active", { boolean: true, filterable: true }),
    ],
    fields: [
      {
        key: "salesman_id",
        label: "Salesman",
        type: "select",
        optionsEndpoint: "salesmen",
        optionsLabelKey: "name",
        optionsValueKey: "id",
        required: true,
      },
      { key: "phone", label: "Phone", type: "text", required: true, maxlength: 20 },
      { key: "label", label: "Label", type: "text", maxlength: 40 },
      { key: "is_active", label: "Active", type: "boolean" },
    ],
  },
  "team-leaders": {
    name: "Team Leaders",
    endpoint: "team-leaders",
    category: "organization",
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 50 },
    ],
  },

  // ─── Financial ─────────────────────────────────────────────────────
  "ar-codes": {
    name: "AR Codes",
    endpoint: "ar-codes",
    category: "financial",
    // The legacy table has no description — the code is self-describing, so
    // there is no series to follow and it stays user-entered.
    columns: [col("code", "Code")],
    fields: [{ key: "code", label: "Code", type: "text", required: true, maxlength: 15 }],
  },
  companies: {
    name: "Companies",
    endpoint: "companies",
    category: "financial",
    // The legacy numeric code became the primary key, so `id` IS the code.
    columns: [col("id", "Code"), col("name", "Name"), col("tin", "TIN")],
    fields: [
      { key: "id", label: "Code", type: "number", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 50 },
      { key: "address", label: "Address", type: "text", maxlength: 50 },
      { key: "tin", label: "TIN", type: "text", maxlength: 20 },
    ],
  },
  banks: {
    name: "Banks",
    endpoint: "banks",
    category: "financial",
    columns: [col("code", "Code"), col("name", "Name"), col("address", "Address")],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 20 },
      { key: "address", label: "Address", type: "text", maxlength: 50 },
      { key: "remarks", label: "Remarks", type: "text", maxlength: 50 },
    ],
  },
  "depository-accounts": {
    name: "Depository Accounts",
    endpoint: "depository-accounts",
    category: "financial",
    // The legacy numeric code became the primary key, so `id` IS the code.
    columns: [
      col("id", "Code"),
      col("bank", "Bank", { filterable: true }),
      col("account_number", "Account Number"),
      col("account_name", "Account Name"),
    ],
    fields: [
      { key: "id", label: "Code", type: "number", generated: true },
      { key: "bank", label: "Bank", type: "text", maxlength: 20 },
      { key: "account_number", label: "Account Number", type: "text", maxlength: 30 },
      { key: "account_name", label: "Account Name", type: "text", maxlength: 50 },
    ],
  },
  discounts: {
    name: "Discounts",
    endpoint: "discounts",
    category: "financial",
    columns: [
      col("code", "Code"),
      col("name", "Name"),
      col("amount", "Amount"),
      col("before_vat", "Before VAT", { boolean: true, filterable: true }),
      col("taxable", "Taxable", { boolean: true, filterable: true }),
    ],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 20 },
      { key: "amount", label: "Amount", type: "number", step: "0.01" },
      { key: "max_amount", label: "Max Amount", type: "number", step: "0.01" },
      { key: "max_sales", label: "Max Sales", type: "number", step: "0.01" },
      { key: "before_amount", label: "Before Amount", type: "boolean" },
      { key: "before_vat", label: "Before VAT", type: "boolean" },
      { key: "type", label: "Type", type: "text", maxlength: 1 },
      { key: "item_type", label: "Item Type", type: "number" },
      { key: "taxable", label: "Taxable", type: "boolean" },
    ],
  },
  "add-ons": {
    name: "Add-Ons",
    endpoint: "add-ons",
    category: "financial",
    columns: [
      col("code", "Code"),
      col("name", "Name"),
      col("amount", "Amount"),
      col("before_vat", "Before VAT", { boolean: true, filterable: true }),
    ],
    fields: [
      { key: "code", label: "Code", type: "text", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 20 },
      { key: "amount", label: "Amount", type: "number", step: "0.01" },
      { key: "max_amount", label: "Max Amount", type: "number", step: "0.01" },
      { key: "before_amount", label: "Before Amount", type: "boolean" },
      { key: "before_vat", label: "Before VAT", type: "boolean" },
      { key: "type", label: "Type", type: "text", maxlength: 1 },
    ],
  },
  "rounding-rules": {
    name: "Rounding Rules",
    endpoint: "rounding-rules",
    category: "financial",
    // The legacy numeric code became the primary key, so `id` IS the code.
    columns: [
      col("id", "Code"),
      col("range_from", "Range From"),
      col("range_to", "Range To"),
      col("value", "Value"),
    ],
    fields: [
      { key: "id", label: "Code", type: "number", generated: true },
      { key: "range_from", label: "Range From", type: "number", step: "0.01" },
      { key: "range_to", label: "Range To", type: "number", step: "0.01" },
      { key: "value", label: "Value", type: "number", step: "0.01" },
    ],
  },

  // ─── System ────────────────────────────────────────────────────────
  modules: {
    name: "Modules",
    endpoint: "modules",
    category: "system",
    columns: [col("group_number", "Group", { filterable: true }), col("code_number", "Code"), col("name", "Name")],
    fields: [
      { key: "group_number", label: "Group Number", type: "number", required: true },
      { key: "code_number", label: "Code Number", type: "number", generated: true },
      { key: "name", label: "Name", type: "text", required: true, maxlength: 50 },
    ],
  },
  "stock-locations": {
    name: "Stock Locations",
    endpoint: "stock-locations",
    category: "system",
    columns: [col("legacy_item_code", "Item Code"), col("legacy_location", "Location"), col("stocks", "Stocks")],
    fields: [
      { key: "legacy_item_code", label: "Item Code", type: "text", required: true, maxlength: 15 },
      { key: "legacy_location", label: "Location", type: "text", required: true, maxlength: 20 },
      { key: "stocks", label: "Stocks", type: "number", step: "0.01" },
    ],
  },

  // ─── System status enums (read-only; workflow internals) ──────────
  "doc-statuses": {
    name: "Document Statuses",
    endpoint: "doc-statuses",
    category: "system",
    readonly: true,
    columns: [col("name", "Name"), col("display_order", "Order")],
    fields: [],
  },
  "pay-statuses": {
    name: "Payment Statuses",
    endpoint: "pay-statuses",
    category: "system",
    readonly: true,
    columns: [col("name", "Name"), col("display_order", "Order")],
    fields: [],
  },
  "movement-types": {
    name: "Movement Types",
    endpoint: "movement-types",
    category: "system",
    readonly: true,
    columns: [col("code", "Code"), col("name", "Name"), col("default_sign", "Sign"), col("display_order", "Order")],
    fields: [],
  },
  "discount-tags": {
    name: "Discount Tags",
    endpoint: "discount-tags",
    category: "system",
    readonly: true,
    columns: [col("code", "Code"), col("name", "Name"), col("display_order", "Order")],
    fields: [],
  },

  // ─── Accounting (read-only reference — vouchers & credit notes) ─────
  // Backed by ReferenceLookupController (index only); migrated/ETL-owned data,
  // not hand-edited here. `readonly` hides create/edit/delete in the UI.
  vendors: {
    name: "Vendors",
    endpoint: "vendors",
    category: "accounting",
    readonly: true,
    columns: [col("vendor_code", "Code"), col("name", "Name")],
    fields: [],
  },
  "chart-accounts": {
    name: "Chart of Accounts",
    endpoint: "chart-accounts",
    category: "accounting",
    readonly: true,
    columns: [col("account_code", "Account Code"), col("account_title", "Title"), col("account_description", "Description")],
    fields: [],
  },
  "deduction-natures": {
    name: "Deduction Natures",
    endpoint: "deduction-natures",
    category: "accounting",
    readonly: true,
    columns: [col("code", "Code")],
    fields: [],
  },
  sites: {
    name: "Sites",
    endpoint: "sites",
    category: "accounting",
    readonly: true,
    columns: [col("site_code", "Site Code")],
    fields: [],
  },
  "cn-customers": {
    name: "Credit-Note Customers",
    endpoint: "cn-customers",
    category: "accounting",
    readonly: true,
    columns: [col("code", "Code"), col("name", "Name")],
    fields: [],
  },
  principals: {
    name: "Principals",
    endpoint: "principals",
    category: "accounting",
    readonly: true,
    columns: [col("principal_code", "Principal Code")],
    fields: [],
  },
  programs: {
    name: "Programs",
    endpoint: "programs",
    category: "accounting",
    readonly: true,
    columns: [col("program_code", "Code"), col("site_code", "Site"), col("description", "Description")],
    fields: [],
  },
};

export const lookupCategories = [
  { key: "customer", label: "Customer" },
  { key: "product", label: "Product Hierarchy" },
  { key: "inventory", label: "Inventory & Operations" },
  { key: "organization", label: "Organization" },
  { key: "financial", label: "Financial" },
  { key: "accounting", label: "Accounting" },
  { key: "system", label: "System" },
] as const;
