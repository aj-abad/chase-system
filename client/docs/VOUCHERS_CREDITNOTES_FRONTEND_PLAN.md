# Vouchers (AP) & Credit Notes (CN) — Frontend Implementation Plan

**Date:** 2026-06-07
**Status:** Backend complete (numbering, posting, GL, hardening, PDF — see `chase-server/docs/VOUCHERS_CREDITNOTES_BUILD_PLAN.md`). **No frontend pages exist** for either module. This plan builds them.
**Canonical reference:** **order-slips** (`app/pages/transactions/order-slips/{index,[id]}.vue`) is the deliberate reference implementation for every list+detail transactional module. Mirror it.

> **Cold-start:** §1 state, §2 source-of-truth, §3 the reuse-vs-build split (read first — it prevents force-fitting the sales-only `Transaction*` components), §4 backend prerequisites that block the selects, §5 the phased plan, §6 the per-module detail design, §7 decisions, §8 open questions.

### Resolved 2026-06-07 (owner)
- **Routing:** these modules live under **`/accounting`** (a new, currently-empty top-level section), NOT `/transactions`. All page paths below are `app/pages/accounting/{vouchers,credit-notes}/…`; nav entry = the `/accounting` hub.
- **§4.1 lookup endpoints — DONE** (backend). `GET /api/{vendors,chart-accounts,deduction-natures,sites,cn-customers,principals,programs}` exist (read-only `ReferenceLookupController`, `?search=` + `?per_page=`). Pickers are unblocked.
- **Invoice-line CRUD — IN scope, backend DONE.** Vouchers manage `vendor_invoices` (the dw_2 tab) via the voucher payload (`invoices[]`); EWT recomputes server-side. Build `Voucher/InvoicesGrid.vue` (resolves §8 Q1).
- **Journal view — deferred** (no §4.2; cut from v1, resolves §8 Q2).
- **CN customer — plain text** for now (`customer_code` free-text input; `cn-customers` picker exists but optional, resolves §8 Q4).

---

## 1. Current state

- **Backend:** both modules have full CRUD + post/unpost/cancel (+ CN reprint) + `auditTrails` + `print` + `EntityChanged` realtime. Endpoints (all `auth:sanctum`):
  - `GET/POST /api/{vouchers,credit-notes}`, `GET/PUT/DELETE /api/{..}/{id}`
  - `POST /api/{..}/{id}/{post,unpost,cancel}`; CN also `POST /api/credit-notes/{id}/reprint`
  - `GET /api/{..}/{id}/audit-trails`; `GET /print/{vouchers,credit-notes}/{id}` (web route, PDF stream)
- **Frontend:** nothing. No pages, types, query/mutation composables, or nav entries.
- **Reusable FE infra (exists, no changes):** `UIServerDataTable`, `SharedDocStatusBadge`, `SharedDetailsPageTopBar`, `SharedAuditLog`, `useCrud`, `useUrlSyncedParams`, `useDateRangeParam`, `useServerSearch`, `useDocStatuses`, `useFormatters`, `useRealtimeInvalidation`, `useDocumentMutations` (base), `useAuditTrailQuery`, `coerceNumbers`, the `$api`/`$echo`/toast plugins, command palette, transactions hub.

---

## 2. Source-of-truth references (read first)

| Topic | Where |
|---|---|
| Canonical list page | `app/pages/transactions/order-slips/index.vue` |
| Canonical detail page | `app/pages/transactions/order-slips/[id].vue` |
| Canonical actions | `app/components/OrderSlip/Actions.vue` |
| FE+BE punch list | memory `project_canonical_module_pattern` |
| API plumbing | `app/plugins/02.api.ts` (`$api`), `04.echo.ts`, `01.vue-query.ts` (toast) |
| Mutations base | `app/composables/api/mutations/useDocumentMutations.ts` |
| Types template | `app/composables/api/types/order-slip.ts`, `.../common.ts`, `.../audit-trail.ts` |
| List data | `app/composables/useCrud.ts` |
| Backend field names | `chase-server` migrations/controllers (see §6) |

---

## 3. Reuse vs build (the key decision)

**Reuse verbatim (no changes):** all the infra in §1 plus `useCrud`, `useDocumentMutations`, `statusRowClass` idiom, breadcrumb header markup, `SharedDetailsPageTopBar` + `SharedAuditLog` + `useRealtimeInvalidation` wiring, `useHead`/`isNew`/`suspense` pattern, the `provide('doc'|'form'|'lineItems')` + `coerceNumbers` form-hydration watcher.

**⚠️ Do NOT reuse the `Transaction*` components** (`TransactionDocumentHeader`, `TransactionLineItemTable`, `TransactionDocumentTotals`, `useCustomerLineItemPrices`, `useSalesCalculation`). They are **sales-document specific** — customer + salesman, item-based lines (`item_id/qty/uom/price`), 5-tier cascading discounts, VAT. Vouchers and credit-notes share none of that shape. Build **bespoke** header + line editors per module (this matches the backend note that vouchers/CN have "hand-rolled detail like CM").

**Build new per module:**
- `app/composables/api/types/{voucher,credit-note}.ts`
- `app/composables/api/queries/use{Voucher,CreditNote}Query.ts`
- `app/composables/api/mutations/use{Voucher,CreditNote}Mutations.ts`
- `app/pages/transactions/{vouchers,credit-notes}/{index,[id]}.vue`
- `app/components/{Voucher,CreditNote}/Actions.vue` + bespoke header/grid components (§6)
- Nav entries (transactions hub `index.vue` + `useGlobalCommands.ts`)

---

## 4. Backend prerequisites (BLOCK the FE selects — settle first)

These do not exist yet and the detail pages need them. Small, low-risk additions to `chase-server`.

1. **Lookup/search endpoints for the pickers.** None of these have routes today:
   - `GET /api/vendors?search=` — voucher vendor select.
   - `GET /api/chart-accounts?search=` — voucher GL-line account_code select.
   - `GET /api/deduction-natures` — voucher deduction/adjustment nature select.
   - `GET /api/sites` — credit-note site select (owns the number series).
   - `GET /api/cn-customers?search=`, `GET /api/principals`, `GET /api/programs` — credit-note header selects.
   - *Recommendation:* thin read-only index controllers (or one generic lookup controller) returning `id`/code/name, paginated + `search`. Mirror the `salesmen`/`customers` index shape that `useServerSearch` already consumes (`{ data: [...] }` or array).
   - *Fallback if deferred:* the bespoke editors accept **free-text codes** (`account_code`, `site_code`, `customer_code`) instead of async pickers. The detail pages work either way; pickers are a UX upgrade.

2. **Journal view for vouchers.** `VoucherController::show` does not return the GL journal. To render the posted journal on the detail page, either add `journal.lines` to `detailRelations()` (the `Voucher::journal()` relation exists, links by `journal_no`→`legacy_journal_no`) or add `GET /api/vouchers/{id}/journal`. *Recommendation:* add a `voucher.journal` + `journal.lines` eager-load; it's one line and keeps the payload self-contained. Defer if journal display is cut from v1.

> Decide §4 before FE Phase 3/4. List pages (FE Phase 2) have **no** such dependency — they only need the already-built index endpoints.

---

## 5. Phased work plan

Ordered low-risk → high-risk; each phase is shippable. Mirrors the canonical rollout (list first = ~70% of the visible win).

### FE Phase 1 — API layer (types + query + mutation composables)
**Goal:** typed client surface; no UI. **Blocks:** all later phases.
- `types/voucher.ts`, `types/credit-note.ts` — `Voucher`/`VoucherItem*`, `CreditNote`/`CreditNoteItem*`, header + line + payload interfaces, status enums (reuse `common.ts` `DocStatus`). Field lists in §6.
- `useVoucherQuery(id)`, `useCreditNoteQuery(id)` — copy `useOrderSlipQuery` (queryKey `[endpoint, id]`, disabled on `'new'`).
- `useVoucherMutations()` = `useDocumentMutations<VoucherPayload>({ endpoint: 'vouchers' })`.
- `useCreditNoteMutations()` = `useDocumentMutations<CreditNotePayload>({ endpoint: 'credit-notes' })` **+ a `reprint(id)`** member (`POST /credit-notes/{id}/reprint`), since the base lacks it.
- Print is `window.open(`${backendUrl}/print/{endpoint}/${id}`)` — no composable.
**Acceptance:** `tsc` clean; a throwaway call to each query/mutation typechecks against the real payload.

### FE Phase 2 — List pages
**Goal:** `vouchers/index.vue` + `credit-notes/index.vue`. **Blocked by:** FE1.
- Copy `order-slips/index.vue`. Swap: endpoint, `useUrlSyncedParams` keys, columns, filters, breadcrumb label, row URL.
- `useCrud('vouchers'|'credit-notes', params)`; `UIServerDataTable` with per-module columns (§6); `SharedDocStatusBadge` in the status cell; `statusRowClass`.
- Filters: status multi-select (`useDocStatuses`), date range (`useDateRangeParam` → `date_from/to`), plus:
  - Vouchers: vendor async (`useServerSearch('vendors', …)`), `voucher_type`. *(needs §4.1 vendor endpoint; until then drop the vendor filter.)*
  - Credit-notes: site (`site_code`), principal — small fixed `UIMultiSelect`s (or async once §4.1 lands).
- Sort: backend already supports relation sort (`vendor`, `customer`) + columns.
- **Nav:** build the **`/accounting`** hub page (`app/pages/accounting/index.vue`, currently empty) with Vouchers + Credit Notes cards (mirror `transactions/index.vue`) + `useGlobalCommands.ts` (`go-`/`new-` commands, e.g. shortcuts `a v` / `a n`).
**Acceptance:** both lists paginate/filter/sort/search against live data; URL reflects state; row-click + middle-click open detail; status badges + row tint render; nav entries route correctly.

### FE Phase 3 — Credit Notes detail page (do first — simpler)
**Goal:** `credit-notes/[id].vue` + `CreditNote/Actions.vue` + bespoke line editor. **Blocked by:** FE1 (+ §4.1 for the customer/site pickers, else free-text).
- Page skeleton copied from order-slip detail: `useHead`, `isNew`/`suspense`, form-hydration watcher with `coerceNumbers(['total_amount'])` + per-line `coerceNumbers(['amount'])`, `provide('doc'|'form'|'lineItems')`, `UIScrollArea` + `space-y-2 pb-2 pr-2`, `SharedDetailsPageTopBar`, `<SharedAuditLog endpoint="credit-notes" :id>`, `useRealtimeInvalidation`.
- **Header form** (bespoke `CreditNote/Header.vue`): `site_code` (select — drives the number; required on create), `customer_code`/`customer` (picker or text), `credit_date`, `doc_date`, `prepared_by`, `principal_code`, `program_code`, `title_1..4`. `:readonly="!canEdit"` (`canEdit = isNew || OPEN`).
- **Line editor** (bespoke `CreditNote/LineItems.vue`): columns **# (sequence_no) · Credit date · Description · Amount**; add/remove rows; editable vs `ReadOnlyRow` by `readonly`. Payload rows include `id` (for diff/upsert), `sequence_no`, `credit_date`, `description`, `amount`. **No item lookup, no discounts.**
- **Total:** `total_amount = Σ amount`, shown read-only (server recomputes; display client-side live).
- **Actions** (`CreditNote/Actions.vue`, status-gated):
  - OPEN: **Save/Create**, **Post** (`/post` — finalize), **Cancel** (reason modal, max 30), **Delete**.
  - POSTED: **Reprint** (`/reprint`), **Print** (`window.open /print` — reprints), **Unpost** (reason modal).
  - **Print** on a draft finalizes it (legacy "print = post") — surface that (label "Post & Print" or a confirm), matching backend `print()`.
  - CANCELLED: read-only.
**Acceptance:** create→assigns `SITE-000000` number + computes total; edit preserves line ids (diff/upsert); post finalizes (status POSTED, `is_draft` NO); reprint bumps copy; cancel zeroes total + reason; print streams PDF; audit log + realtime work.

### FE Phase 4 — Vouchers detail page (complex)
**Goal:** `vouchers/[id].vue` + `Voucher/Actions.vue` + bespoke multi-grid editor + balance/EWT/journal. **Blocked by:** FE1 (+ §4.1 vendor/chart-account/nature pickers, §4.2 journal view).
- Page skeleton as above (`coerceNumbers` the money fields: `amount, invoice_amount, deduction_amount, adjustment_amount, ewt_amount, check_amount` + per-line `debit/credit/amount`).
- **Header form** (`Voucher/Header.vue`): `is_expense` toggle (EXPENSE/SUPPLIER — drives series + which fields show), `vendor_id`/`pay_to`/`address`, `date`, `voucher_type`, `particulars`, `particulars_ext` (expense), `invoice_no`, `po_no`, project fields, **check block** (`check_bank`, `check_no`, `check_date`, `check_amount`) shown when bank ≠ CASH, signatories (`prepared_by/checked_by/approved_by/received_by`).
- **GL distribution grid** (`Voucher/AccountsGrid.vue`): columns **Account (account_code) · Particulars · Debit · Credit**; add/remove; rows carry `id`. **Live balance indicator** — Σdebit vs Σcredit, a "Balanced ✓ / Out of Balance" badge; the **Post button is disabled unless balanced & both > 0** (mirror the backend guard so the user never hits the 422).
- **Deductions grid** (`Voucher/DeductionsGrid.vue`) + **Adjustments grid** (`Voucher/AdjustmentsGrid.vue`): columns **Nature · Entry ref · Remarks · Amount**; rows carry `id`.
- **Invoices grid** (`Voucher/InvoicesGrid.vue`) — IN scope (backend done): columns **Invoice no · Invoice date · Due date · Amount · Net amount · EWT? (is_ewt) · EWT amount**; rows carry `id`; payload key `invoices[]`. `ewt_amount` is server-computed from `net_amount` (read-only unless `is_manual='Y'`); `vendor_id` defaults to the header vendor. Drives the supplier-side payable.
- **Payable summary** (`Voucher/Summary.vue`, read-only, mirrors `of_computeinvoice`): Invoice − Deductions + Adjustments − EWT = **Net payable** (= `check_amount`).
- **Journal view** — **deferred** (cut from v1; the voucher `show` payload carries no journal lines yet).
- **Actions** (`Voucher/Actions.vue`, status-gated):
  - OPEN: **Save/Create**, **Post** (gated on balance), **Cancel** (reason), **Delete**.
  - POSTED: **Print** (`window.open`), **Unpost** (reason — writes GL reversal), **Cancel** (reason — writes GL reversal + zeroes).
  - CANCELLED: read-only.
**Acceptance:** create assigns dual-counter number (`E-`/`S-` + global); balanced post creates the journal and flips status; out-of-balance Post is disabled client-side; unpost/cancel show the reversal in the journal view; EWT/summary render; edit preserves line ids across all three grids; audit + realtime + print work.

### FE Phase 5 — Polish & verify
- Empty states, loading skeletons (`is-loading`/`is-fetching`), error toasts (auto via mutation cache), readonly gating audit (no editable controls when not `canEdit`).
- Manual verification against the running app (preview login `BORIGAS` / `changeme`, memory `reference_preview_credentials`): create→post→print→cancel each module; screenshot.
- If the client has component tests, add list-render + actions-gating specs; else rely on manual verification.
**Acceptance:** both modules reach order-slips-level UX parity; full lifecycle works end-to-end against the backend.

**Suggested order:** FE1 → FE2 → §4 prerequisites → FE3 (CN) → FE4 (Voucher) → FE5.

---

## 6. Per-module field/column reference

**Credit-note list columns:** Doc No. (`legacy_doc_no`) · Date (`credit_date`) · Customer (`cnCustomer.name`/`customer_code`) · Site (`site_code`) · Amount (`total_amount`) · Status (`doc_status_name`).
**Credit-note header fields:** `legacy_doc_no`, `credit_date`, `doc_date`, `customer_code`, `customer_id`, `site_code`, `principal_code`, `program_code`, `prepared_by`, `title_1..4`, `is_draft`, `printed_copy`, `total_amount`, `doc_status_*`, `pay_status_*`, `cancelled_reason`, `unposted_reason`. **Lines** (`items[]`): `id`, `sequence_no`, `credit_date`, `description`, `amount`.

**Voucher list columns:** Voucher (`voucher_code`/`legacy_voucher_no`) · Date (`date`) · Pay to (`pay_to`/`vendor.name`) · Type (`voucher_type`) · Amount (`amount`) · Status (`doc_status_name`).
**Voucher header fields:** `legacy_voucher_no`, `voucher_code`, `vendor_id`(+`vendor`), `date`, `voucher_type`, `particulars`, `particulars_ext`, `pay_to`, `address`, `invoice_no`, `po_no`, `is_expense`, `has_ewt`, check block (`check_bank/check_no/check_date/check_amount`), signatories, project fields, `journal_no`, `vouch_status`, `date_posted/posted_by`, `date_cancelled`, `printed_check`, totals (`amount/invoice_amount/deduction_amount/adjustment_amount/ewt_amount`), `doc_status_*`, reasons. **Lines:** `accounts[]` (`id, account_code, particulars, debit, credit, entry_ref, remarks`), `deductions[]`/`adjustments[]` (`id, nature_id(+nature), entry_ref, remarks, amount`).

---

## 7. Decisions (defaults chosen)
1. **Bespoke detail editors**, not `Transaction*` (domain mismatch). §3.
2. **Number coercion** on hydrate (pg `numeric` → string in JSON): `coerceNumbers` every money/decimal field, header and line.
3. **Client balance gate** for voucher Post: disable until Σdebit==Σcredit>0 (mirror backend guard; backend still enforces).
4. **CN print = post**: Print on a draft finalizes it; label it so the user knows (matches backend + legacy).
5. **Lookup pickers** via new thin endpoints (§4.1); free-text code fallback if those are deferred.
6. **Mutations** reuse `useDocumentMutations`; only CN adds `reprint`. Print stays `window.open`.

## 8. Open questions
1. **Vendor-invoice / EWT line editing** — backend doesn't manage `vendor_invoices` (the `dw_2` tab) via API yet; EWT is computed from them server-side. v1 voucher detail shows EWT read-only and omits an invoice-line grid. Confirm whether invoice-line CRUD is in scope (then add backend + a `Voucher/InvoicesGrid.vue`).
2. **Journal view** — include in v1 (needs §4.2) or defer?
3. **Lookup endpoints** — build the §4.1 set now, or ship v1 with free-text codes?
4. **CN customer link** — `customer_code` is a legacy string (FK deferred). Picker source = `cn_customers` (needs §4.1) or plain text for now?
5. **Finance nav group** — new "Accounting/Finance" category in the transactions hub, or fold under an existing one?

## 9. Risks
- **Forcing the sales `Transaction*` components** onto these modules — wastes effort; they don't fit (§3).
- **Missing lookup endpoints** (§4.1) block the nicest UX; mitigate with free-text fallback so FE isn't hard-blocked.
- **Decimal-as-string** from Postgres → `NaN`/`.toFixed` errors if not coerced (§7.2).
- **Voucher balance UX** drifting from the backend guard — keep the client check identical (Σdebit==Σcredit>0).
- **Journal view** without §4.2 has no data source — gate the section on payload presence.

## 10. Definition of done
- Both modules: list (filter/sort/search/paginate, URL-synced, status badges) + detail (bespoke header + line grids, totals/summary, status-gated actions, reason modals, print, audit log, realtime) at order-slips parity.
- Voucher detail enforces the balance gate and renders EWT/summary (+ journal if §4.2 shipped).
- Nav entries + command-palette routes.
- Lifecycle verified end-to-end against the backend (manual, preview creds); `tsc` clean.
