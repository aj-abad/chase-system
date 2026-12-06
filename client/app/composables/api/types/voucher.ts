import type { DocumentStatus, SimpleDocStatus } from './common'

/** Vouchers transition OPEN → POSTED | CANCELLED. */
export type VoucherDocStatus = SimpleDocStatus

/** EXPENSE vouchers prefix the code with E-, SUPPLIER vouchers with S-. */
export type VoucherType = 'EXPENSE' | 'SUPPLIER' | string

export interface RelatedVendor {
  id: number
  name: string | null
}

/** A single GL distribution line (voucher_accounts). */
export interface VoucherAccount {
  id?: number
  account_code: string | null
  particulars: string | null
  debit: number
  credit: number
  entry_ref?: string | null
  remarks?: string | null
  chartAccount?: { account_code: string; account_title: string | null } | null
}

/** A deduction OR adjustment line — identical shape, different table. */
export interface VoucherNatureLine {
  id?: number
  nature_id: number | null
  entry_ref: string | null
  remarks: string | null
  amount: number
  nature?: { id: number; code: string | null } | null
}
export type VoucherDeduction = VoucherNatureLine
export type VoucherAdjustment = VoucherNatureLine

/** A vendor-invoice line (the legacy dw_2 tab) — drives EWT + the payable. */
export interface VoucherInvoiceLine {
  id?: number
  vendor_id?: number | null
  invoice_no: string | null
  invoice_date: string | null
  due_date: string | null
  term_code?: string | null
  amount: number
  net_amount: number
  ewt_amount: number
  is_ewt: 'Y' | 'N' | string | null
  is_manual?: 'Y' | 'N' | string | null
}

export interface Voucher {
  id: number
  legacy_voucher_no: number | null
  voucher_code: string | null
  vendor_id: number | null
  vendor?: RelatedVendor | null
  date: string | null
  voucher_type: VoucherType | null
  particulars: string | null
  particulars_ext: string | null
  pay_to: string | null
  address: string | null
  invoice_no: string | null
  po_no: string | null
  is_expense: 'Y' | 'N' | string | null
  has_ewt: 'Y' | 'N' | string | null
  is_prepaid: 'Y' | 'N' | string | null
  check_bank: string | null
  check_no: string | null
  check_date: string | null
  check_amount: number
  prepared_by: string | null
  checked_by: string | null
  approved_by: string | null
  received_by: string | null
  requested_by?: string | null
  project_id: string | null
  project_name: string | null
  journal_no: number | null
  vouch_status: string | null
  date_posted: string | null
  posted_by: string | null
  date_cancelled: string | null
  printed_check: number | null
  // Roll-up totals (server-computed).
  amount: number
  invoice_amount: number
  deduction_amount: number
  adjustment_amount: number
  ewt_amount: number
  doc_status_id: number | null
  doc_status_name: VoucherDocStatus | DocumentStatus | null
  cancelled_reason?: string | null
  unposted_reason?: string | null
  accounts: VoucherAccount[]
  deductions: VoucherDeduction[]
  adjustments: VoucherAdjustment[]
  vendor_invoices?: VoucherInvoiceLine[]
  creator?: { id: number; name: string } | null
  created_at: string
  updated_at: string
  created_by?: number
}

export interface VoucherAccountPayload {
  id?: number
  account_code: string | null
  particulars?: string | null
  debit?: number
  credit?: number
  remarks?: string | null
}

export interface VoucherNatureLinePayload {
  id?: number
  nature_id: number | null
  entry_ref?: string | null
  remarks?: string | null
  amount?: number
}
export type VoucherDeductionPayload = VoucherNatureLinePayload
export type VoucherAdjustmentPayload = VoucherNatureLinePayload

export interface VoucherInvoiceLinePayload {
  id?: number
  invoice_no?: string | null
  invoice_date?: string | null
  due_date?: string | null
  term_code?: string | null
  amount?: number
  net_amount?: number
  is_ewt?: string | null
  is_manual?: string | null
  ewt_amount?: number
}

export interface VoucherPayload {
  date: string | null
  vendor_id: number | null
  voucher_type: VoucherType | null
  pay_to: string | null
  address: string | null
  particulars: string | null
  particulars_ext: string | null
  invoice_no: string | null
  po_no: string | null
  is_expense: string | null
  has_ewt?: string | null
  check_bank: string | null
  check_no: string | null
  check_date: string | null
  check_amount?: number
  prepared_by: string | null
  checked_by: string | null
  approved_by: string | null
  received_by: string | null
  project_id: string | null
  project_name: string | null
  invoice_amount?: number
  ewt_amount?: number
  accounts: VoucherAccountPayload[]
  deductions: VoucherDeductionPayload[]
  adjustments: VoucherAdjustmentPayload[]
  invoices?: VoucherInvoiceLinePayload[]
}
