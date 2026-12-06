/**
 * Per-document doc status types. Each document type only transitions through
 * a subset of the full vocabulary. Backend stores these as FK to the
 * `doc_statuses` lookup table; the frontend reads `doc_status_name` and
 * sends `doc_status_id` for filtering.
 */

/** PO, SR, PI, CM, DM, DamageMemo, LT, MSI, MSO, SA, TI, TO, Picklist, Remittance */
export type SimpleDocStatus = 'OPEN' | 'POSTED' | 'CANCELLED'

/** OPEN → SCANNING → PRINTED → POSTED | CANCELLED */
export type OrderSlipDocStatus = SimpleDocStatus | 'SCANNING' | 'PRINTED'

/** OPEN → PENDING → SCANNING → POSTED | CANCELLED */
export type SalesInvoiceDocStatus = SimpleDocStatus | 'PENDING' | 'SCANNING'

/** OPEN → LOADING → RELEASED → POSTED | CANCELLED */
export type VanLoadingDocStatus = SimpleDocStatus | 'LOADING' | 'RELEASED'

/** OPEN → POSTED (no cancel) */
export type CashierDepositDocStatus = 'OPEN' | 'POSTED'

/** OPEN → POSTED/PRINTED → CLOSED (the buyer is done with the order) | CANCELLED */
export type PurchaseOrderDocStatus = OrderSlipDocStatus | 'CLOSED'

/** Union of all per-document statuses + reserved values in the lookup table */
export type DocumentStatus =
  | SimpleDocStatus
  | OrderSlipDocStatus
  | SalesInvoiceDocStatus
  | VanLoadingDocStatus
  | CashierDepositDocStatus
  | PurchaseOrderDocStatus
  | 'CLEARED'
  | 'RETURNED'
  | 'SCAN_STAGED'
  | 'COMPLETING'

export interface DocStatus {
  id: number
  name: DocumentStatus
  display_order: number
}

/**
 * Pay status name strings — 4 values across two workflow domains:
 * Sales/AR: UNPAID → PAID | Memo: UNCLAIMED → CLAIMED
 * Backend stores as FK to `pay_statuses` lookup table.
 */
export type PayStatusName = 'UNPAID' | 'UNCLAIMED' | 'PAID' | 'CLAIMED'

export interface PayStatus {
  id: number
  name: PayStatusName
  display_order: number
}

export interface PaginatedResponse<T = Record<string, any>> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface CreateResponse {
  id: number
}

export interface PostResponse {
  doc_status_id: number
  doc_status_name: DocumentStatus
  [key: string]: any
}

export interface CancelPayload {
  cancelled_reason: string
}
