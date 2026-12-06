/**
 * VERIFIED sits between OPEN and POSTED: the legacy Verify Payment gate
 * (ARP001 / VERIFYMULTI). A verified collection is still unposted and still
 * correctable — correcting it drops back to OPEN.
 */
export type ArPaymentStatus = 'OPEN' | 'VERIFIED' | 'POSTED' | 'CANCELLED'

export interface ArPaymentLine {
  id?: number
  si_no: string
  customer_code: string
  company: string
  ar_type: string
  gross_amount: number
  cash_amount: number
  check_amount: number
  cm_amount: number
  cn_amount: number
  check_no: string | null
}

export interface ArPayment {
  id: number
  doc_date: string
  delivery_date: string | null
  ar_ledger_id: number | null
  remittance_id: number | null
  collector_code: string
  ao_code: string | null
  amount_rs: number
  status: ArPaymentStatus
  verified_at: string | null
  verifier?: { id: number, name: string } | null
  items: ArPaymentLine[]
  created_at: string
  updated_at: string
}

export interface ArPaymentCreatePayload {
  doc_date: string
  delivery_date: string | null
  ar_ledger_id: number | null
  remittance_id: number | null
  collector_code: string
  ao_code: string | null
  lines: ArPaymentLine[]
}
