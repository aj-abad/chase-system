/** OPEN → POSTED | CANCELLED — the subset a cashier switching uses. */
export type CashierSwitchingDocStatus = 'OPEN' | 'POSTED' | 'CANCELLED'

/**
 * A cheque-switching record (legacy TPRXSW): a previously remitted/deposited
 * cheque is withdrawn and swapped for a replacement instrument (cash or another
 * cheque). Header-only — no line items.
 */
export interface CashierSwitching {
  id: number
  legacy_doc_no: number | null
  customer_id: number | null
  customer?: { id: number; name: string; code: string }
  doc_date: string
  remarks: string | null
  cancelled_reason: string | null

  // Withdrawn instrument (the cheque being pulled back).
  withdrawn_type: string | null
  withdrawn_amount: number
  withdrawn_check_no: string | null
  withdrawn_check_date: string | null
  withdrawn_bank: string | null
  withdrawn_check_class: string | null

  // Replacement instrument (cash or the substitute cheque).
  replacement_type: string | null
  replacement_amount: number | null
  replacement_check_no: string | null
  replacement_check_date: string | null
  replacement_bank: string | null
  replacement_check_class: string | null
  replacement_deposit_account: string | null

  // Legacy deposit linkage.
  deposit_doc_no: number | null
  deposit_date: string | null

  doc_status_id: number | null
  doc_status_name: CashierSwitchingDocStatus | null
  created_at: string
  updated_at: string
  created_by?: string
}

export interface CashierSwitchingPayload {
  doc_date: string
  customer_id: number | null
  remarks: string | null

  withdrawn_type: string | null
  withdrawn_amount: number
  withdrawn_check_no: string | null
  withdrawn_check_date: string | null
  withdrawn_bank: string | null
  withdrawn_check_class: string | null

  replacement_type: string | null
  replacement_amount: number | null
  replacement_check_no: string | null
  replacement_check_date: string | null
  replacement_bank: string | null
  replacement_check_class: string | null
  replacement_deposit_account: string | null

  deposit_doc_no: number | null
  deposit_date: string | null
}
