<template>
  <UIScrollArea>
    <div class="p-6">
      <header class="mb-6">
        <h1 class="text-2xl font-medium">Transactions</h1>
      </header>
      <div class="mb-4" v-for="(items, category) in modules" :key="category">
        <h2 class="mb-2 text-sm font-medium text-black/50">{{ category }}</h2>
        <div class="flex max-w-5xl">
          <ul class="grid w-full grid-cols-3 gap-2">
            <li v-for="item in items" :key="item.to">
              <NuxtLink
                :to="item.to"
                class="bg-white border border-black/10 hover:bg-gray-50 p-3 rounded-xl flex items-start gap-3"
                draggable="false">
                <component :is="item.icon" class="size-6 mt-0.5" weight="duotone" />
                <div>
                  <h2 class="font-medium leading-tight mb-0.5">{{ item.label }}</h2>
                  <p class="text-sm text-black/40">{{ item.description }}</p>
                </div>
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </UIScrollArea>
</template>

<script setup lang="ts">
import {
  PhArrowArcLeft,
  PhArrowLineRight,
  PhArrowsLeftRight,
  PhArrowSquareIn,
  PhArrowSquareOut,
  PhArrowUDownLeft,
  PhBarcode,
  PhChartBar,
  PhClipboardText,
  PhHandshake,
  PhInvoice,
  PhListChecks,
  PhMagnifyingGlass,
  PhPackage,
  PhPlusMinus,
  PhReceipt,
  PhSealCheck,
  PhStackMinus,
  PhStackPlus,
  PhVan,
  PhWarehouse,
} from "@phosphor-icons/vue";

const modules = {
  Reports: [
    {
      to: "/reports/transactions-sms-summary-per-salesman",
      label: "Salesman SMS Summary",
      description: "SMS activity per salesman",
      icon: PhChartBar,
    },
    {
      to: "/reports/transactions-booked-items",
      label: "Booked Items Inquiry",
      description: "Inquire booked items by period",
      icon: PhMagnifyingGlass,
    },
    {
      to: "/reports/transactions-released-items",
      label: "Released Items Inquiry",
      description: "Inquire released items by period",
      icon: PhArrowLineRight,
    },
  ],
  Supplier: [
    {
      to: "/transactions/purchase-orders",
      label: "Purchase Orders",
      description: "Order goods from suppliers",
      icon: PhClipboardText,
    },
    {
      to: "/transactions/stock-receiving",
      label: "Stock Receiving",
      description: "Receive goods from suppliers",
      icon: PhWarehouse,
    },
    {
      to: "/transactions/servicing-orders",
      label: "Supplier Servicing",
      description: "Consignment sales with commission",
      icon: PhHandshake,
    },
    {
      to: "/transactions/damage-memos",
      label: "Damage Memos",
      description: "Return damaged goods to suppliers",
      icon: PhArrowArcLeft,
    },
  ],
  Customer: [
    {
      to: "/transactions/order-slips",
      label: "Order Slips",
      description: "Create customer orders",
      icon: PhReceipt,
    },
    {
      to: "/transactions/picklists",
      label: "Picklists",
      description: "Consolidate orders for packing",
      icon: PhListChecks,
    },
    {
      to: "/transactions/wrr",
      label: "Warehouse Release",
      description: "Release picked orders for delivery",
      icon: PhPackage,
    },
    {
      to: "/transactions/sales-invoices",
      label: "Sales Invoices",
      description: "Generate and post customer invoices",
      icon: PhInvoice,
    },
    {
      to: "/transactions/credit-memos",
      label: "Credit Memos",
      description: "Process customer returns and credits",
      icon: PhArrowUDownLeft,
    },
    {
      to: "/transactions/pickup-authorities",
      label: "Pickup Authorities",
      description: "Authorize pickup of customer returns",
      icon: PhSealCheck,
    },

    {
      to: "/transactions/van-loadings",
      label: "Van Loading",
      description: "Load vans for selling routes",
      icon: PhVan,
    },
  ],
  "Stock Movement": [
    {
      to: "/transactions/transfer-out",
      label: "Stock Out",
      description: "Send stock to another branch",
      icon: PhArrowSquareOut,
    },
    {
      to: "/transactions/transfer-ins",
      label: "Stock In",
      description: "Receive stock from another branch",
      icon: PhArrowSquareIn,
    },
    {
      to: "/transactions/stock-adjustments",
      label: "Stock Adjustment",
      description: "Reconcile inventory discrepancies",
      icon: PhPlusMinus,
    },
    {
      to: "/transactions/physical-inventory",
      label: "Inventory Counts",
      description: "Count stock and record variances",
      icon: PhBarcode,
    },
    {
      to: "/transactions/misc-stock-in",
      label: "Stock In (Misc)",
      description: "Add stock from non-purchase sources",
      icon: PhStackPlus,
    },
    {
      to: "/transactions/misc-stock-outs",
      label: "Stock Out (Misc)",
      description: "Remove stock for non-sales reasons",
      icon: PhStackMinus,
    },
    {
      to: "/transactions/location-transfers",
      label: "Location Transfer",
      description: "Move stock between locations",
      icon: PhArrowsLeftRight,
    },
  ],
};
</script>
