# CLAUDE.md — Chase RMS Client

## Project Overview

**Chase RMS** is a centralized Record Management System for **Chase Distribution Incorporated**, an FMCG distributor. This Nuxt 4 SPA replaces a legacy compiled binary with no source code. Deployed on a local network server, accessed via browser.

For project background: `~/Desktop/Projects/Chase/docs/2025-05-23 PROPOSAL Chase Mega Corporation.pdf`

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Nuxt 4 (`^4.3.1`) — SSR **disabled** (SPA mode) |
| UI Framework | Vue 3 (`^3.5.30`) with Composition API |
| Language | TypeScript |
| Styling | Tailwind CSS v4 via `@tailwindcss/vite` Vite plugin |
| Component Library | Reka UI (`^2.9.1`) — headless, accessible Vue components |
| Server State | TanStack Vue Query (`@tanstack/vue-query ^5.92.9`) |
| Tables | TanStack Vue Table (`@tanstack/vue-table ^8.21.3`) |
| Utilities | VueUse (`@vueuse/nuxt ^14.2.1`) — `refDebounced`, etc. |
| Icons | Phosphor Icons (`@phosphor-icons/vue ^2.2.1`) |
| Toasts | vue-sonner (`^2.0.9`) — CSS must be imported via `vue-sonner/style.css` |
| Date | date-fns (`^4.1.0`), @internationalized/date (`^3.12.0`) |
| Real-Time | Laravel Echo (`^2.3.4`) + pusher-js (`^8.5.0`) — connects to backend Reverb WebSocket server |
| Package Manager | **pnpm** |

---

## Architecture

### Plugins (`app/plugins/`)

| Plugin | Purpose |
|---|---|
| `01.vue-query.ts` | Registers TanStack Vue Query with global `MutationCache.onError` → auto-toasts all mutation errors |
| `02.api.ts` | Creates `$api` via `$fetch.create()` with base URL (`runtimeConfig.public.backendUrl`), XSRF token, credentials |
| `03.toast.ts` | Provides `$toast` (vue-sonner) globally |
| `04.echo.ts` | Initializes Laravel Echo with Reverb broadcaster. Provides `$echo` globally. Uses custom `authorizer` to read XSRF token fresh on each channel auth request |

### Composables (`app/composables/`)

| Composable | Purpose |
|---|---|
| `useAuth.ts` | Login/logout, current user |
| `useCrud.ts` | Generic paginated list queries with search, sort, filter |
| `useLookup.ts` | Fetch small lookup datasets (salesmen, branches, etc.). Supports `{ perPage }` option for paginated endpoints |
| `useServerSearch.ts` | Debounced server-side search for large datasets (customers). Returns reactive options + selectedLabel for edit mode |
| `useFormatters.ts` | Currency, date formatting |
| `useSalesCalculation.ts` | Line item and header discount/total calculations |
| `useRealtimeInvalidation.ts` | Subscribes to a WebSocket channel and invalidates TanStack Query cache on entity changes. See **Real-time invalidation** below |
| `api/mutations/` | Per-entity mutation composables wrapping `useDocumentMutations` |
| `api/queries/` | Per-entity query composables |
| `api/types/` | TypeScript interfaces for API payloads/responses |

### UI Components (`app/components/UI/`)

All are headless Reka UI wrappers styled with Tailwind:

| Component | Notes |
|---|---|
| `SearchableSelect.vue` | Combobox with client-side OR server-side search. Exports `SearchableOption` interface. Supports `async` prop for server-side mode, `disabled`, `isSearching`, `selectedLabel` |
| `DataTable.vue` | TanStack Vue Table wrapper |
| `DatePicker.vue` | Reka UI date picker |
| `Modal.vue` | Dialog with confirm/cancel |
| `FormSection.vue` | Collapsible form group |
| `MultiSelect.vue` | Listbox-based multi-select for filters |
| `NumberInput.vue` | Numeric input |
| `Select.vue` | Basic select dropdown |
| `Pagination.vue` | Page navigation |
| Others | Button, Input, Textarea, Checkbox, ScrollArea, Tabs, BackButton, ReadOnlyField, SortHeader |

### Transaction Components (`app/components/Transaction/`)

| Component | Notes |
|---|---|
| `DocumentHeader.vue` | Shared header form (customer, salesman, date, location, etc.) with async customer search pass-through |
| `LineItemTable.vue` | Editable line items with item lookup on Enter, auto price fetch, discount/total calculation |
| `DocumentTotals.vue` | Header discounts + computed totals (gross, net, VAT) |
| `BarcodeScanner.vue` | Camera-based barcode scanning |

### Pages (`app/pages/`)

Fully built modules: Transactions (order slips, sales invoices, credit memos, picklists, purchase orders, stock receiving, damage memos, debit memos, transfers, stock adjustments, location transfers, WRR), Customers, Suppliers, Items, Booking & Van, Cashier, Dispatch Clearing, Account Receivables, Maintenance (lookups), Reports, Scan Module.

---

## Key Patterns

### API errors
All mutation errors are auto-toasted via `MutationCache.onError` in `01.vue-query.ts`. Pages do NOT need `alert()` or manual toast calls — just `try/catch` for flow control (preventing navigation on error).

### Lookup data
- **Small datasets** (< 200 records): `useLookup(endpoint)` — fetches once, client-side filter
- **Large datasets** (customers: 12k+): `useServerSearch(endpoint, searchTerm, opts)` — debounced server search via `?search=TERM&per_page=20`
- **Medium datasets** (suppliers: 195): `useLookup('suppliers', undefined, { perPage: 200 })` — fetch all with explicit per_page

### SearchableSelect async mode
When using `SearchableSelect` with `async` prop:
- Pass `v-model:search-term` bound to a ref wired to `useServerSearch`
- Pass `:options`, `:is-searching`, `:selected-label` from the composable
- Listen to `@select` and call `onSelect` from the composable to cache the label
- Reka UI's `ignoreFilter` is set automatically — options come from the server

### Document mutations
`useDocumentMutations(endpoint)` provides `create`, `update`, `post`, `cancel` with auto cache invalidation. Extended per-entity (e.g., `useOrderSlipMutations` adds `print`).

### Real-time invalidation
`useRealtimeInvalidation({ endpoint, id? })` subscribes to a private WebSocket channel (`entity.{endpoint}`) via Laravel Echo and invalidates TanStack Query cache when the backend broadcasts an `EntityChanged` event.

```typescript
// Detail page — invalidates both the record query and list query:
useRealtimeInvalidation({ endpoint: 'order-slips', id: () => route.params.id as string })

// List page — invalidates the list query only:
useRealtimeInvalidation({ endpoint: 'order-slips' })
```

Query key mapping mirrors `useDocumentMutations`: `['crud', endpoint]` for lists, `[endpoint, id]` for single records. Channel cleanup is automatic via `onScopeDispose`.

The Reverb WebSocket port is configured via `runtimeConfig.public.reverbPort` (default `8090`).

### Command palette and shortcuts
This project uses [@arcon.mobi/nuxt-cmdk](https://www.npmjs.com/package/@arcon.mobi/nuxt-cmdk). `<CmdkPalette />` and `<CmdkSequenceIndicator />` are mounted in `app/app.vue`; the `cmdk:error` hook is wired to vue-sonner there. Defaults: `mod+k` to open, fuzzy search, 1500ms sequence timeout.

- Register commands with `useCommands([...])` in the component that owns them — do not maintain a central registry.
- Always set an explicit `id` on each command (auto-IDs warn and break incremental updates).
- Read reactive state inside the `action` body, not by swapping the function reference (`action` is excluded from structural diff).
- See `node_modules/@arcon.mobi/nuxt-cmdk/AGENTS.md` for the full API, shortcut grammar, and gotchas.

---

## Development Commands

```bash
pnpm dev          # Dev server at http://localhost:3000
pnpm build        # Production build
pnpm preview      # Preview production build
pnpm postinstall  # nuxt prepare (generates types)
```

Backend: `cd chase-server && php artisan serve` (port 8000)

---

## Notes

- SSR is disabled — pure SPA, LAN deployment only
- Backend URL configured via `runtimeConfig.public.backendUrl` (default `http://localhost:8000`)
- Tailwind v4 uses `@import "tailwindcss"` — NOT `@tailwind` directives
- Use `pnpm`, not npm or yarn
- vue-sonner requires `import 'vue-sonner/style.css'` in `app.vue` for toast styles
