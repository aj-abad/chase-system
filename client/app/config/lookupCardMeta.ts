import type { Component } from "vue";
import {
  PhAddressBook,
  PhArrowsLeftRight,
  PhBank,
  PhBarcode,
  PhBookOpen,
  PhBriefcase,
  PhBuildings,
  PhCalculator,
  PhClipboardText,
  PhFlag,
  PhFolder,
  PhFolders,
  PhIdentificationBadge,
  PhMapPin,
  PhMapTrifold,
  PhMoney,
  PhPercent,
  PhPhone,
  PhPlusCircle,
  PhRuler,
  PhScissors,
  PhSignpost,
  PhSquaresFour,
  PhStack,
  PhStorefront,
  PhTable,
  PhTag,
  PhTagSimple,
  PhTreeStructure,
  PhTruck,
  PhUserGear,
  PhUsersFour,
  PhUsersThree,
  PhVan,
  PhVault,
  PhWarehouse,
  PhWarningOctagon,
} from "@phosphor-icons/vue";

/**
 * Presentational metadata (icon + one-line description) for the Maintenance
 * hub cards on /lookup-data. Keyed by the same slugs as `lookupTables`
 * (see ./lookupTables). Kept beside — not inside — the table config so the
 * data/column definitions there stay uncluttered. Any slug missing here falls
 * back to `LOOKUP_CARD_FALLBACK_ICON` and renders without a description.
 */
export const LOOKUP_CARD_FALLBACK_ICON: Component = PhTable;

export const lookupCardMeta: Record<string, { icon: Component; description: string }> = {
  // ─── Customer ──────────────────────────────────────────────────────
  "customer-types": { icon: PhTag, description: "Classify customers by type" },
  "customer-groups": { icon: PhUsersThree, description: "Group customers for pricing and reports" },
  areas: { icon: PhMapPin, description: "Geographic sales areas" },
  routes: { icon: PhSignpost, description: "Delivery and selling routes" },

  // ─── Product Hierarchy ─────────────────────────────────────────────
  departments: { icon: PhStack, description: "Top level of the product hierarchy" },
  classifications: { icon: PhTreeStructure, description: "Product classes within departments" },
  categories: { icon: PhFolders, description: "Categories within classifications" },
  "sub-categories": { icon: PhFolder, description: "Finest level of product grouping" },

  // ─── Inventory & Operations ────────────────────────────────────────
  "units-of-measure": { icon: PhRuler, description: "Selling units and conversion factors" },
  "bad-order-types": { icon: PhWarningOctagon, description: "Reasons for damaged or bad stock" },

  // ─── Organization ──────────────────────────────────────────────────
  branches: { icon: PhStorefront, description: "Company branches and addresses" },
  vehicles: { icon: PhVan, description: "Delivery vehicles and capacities" },
  "salesman-groups": { icon: PhUsersFour, description: "Group salesmen for reporting" },
  salesmen: { icon: PhIdentificationBadge, description: "Field sales personnel" },
  "salesman-phones": { icon: PhPhone, description: "Salesman numbers for SMS ordering" },
  "team-leaders": { icon: PhUserGear, description: "Dispatch and delivery team leads" },

  // ─── Financial ─────────────────────────────────────────────────────
  "ar-codes": { icon: PhBarcode, description: "Accounts-receivable reference codes" },
  companies: { icon: PhBuildings, description: "Billing companies and TINs" },
  banks: { icon: PhBank, description: "Banks for deposits and cheques" },
  "depository-accounts": { icon: PhVault, description: "Company bank accounts" },
  discounts: { icon: PhPercent, description: "Discount schemes and limits" },
  "add-ons": { icon: PhPlusCircle, description: "Additional charges on documents" },
  "rounding-rules": { icon: PhCalculator, description: "Amount-rounding thresholds" },

  // ─── Accounting (read-only reference) ──────────────────────────────
  vendors: { icon: PhTruck, description: "Accounts-payable vendors" },
  "chart-accounts": { icon: PhBookOpen, description: "General-ledger account codes" },
  "deduction-natures": { icon: PhScissors, description: "Nature of AP deductions" },
  sites: { icon: PhMapTrifold, description: "Accounting site codes" },
  "cn-customers": { icon: PhAddressBook, description: "Customers eligible for credit notes" },
  principals: { icon: PhBriefcase, description: "Supplier principals" },
  programs: { icon: PhClipboardText, description: "Trade programs by site" },

  // ─── System ────────────────────────────────────────────────────────
  modules: { icon: PhSquaresFour, description: "System module registry" },
  "stock-locations": { icon: PhWarehouse, description: "Per-item stock-location records" },
  "doc-statuses": { icon: PhFlag, description: "Document workflow states" },
  "pay-statuses": { icon: PhMoney, description: "Payment workflow states" },
  "movement-types": { icon: PhArrowsLeftRight, description: "Stock-movement classifications" },
  "discount-tags": { icon: PhTagSimple, description: "Discount tag labels" },
};
