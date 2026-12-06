import type { PayStatusName } from './common'

export type ArStatus = 'OPEN' | 'POSTED' | 'CANCELLED'

export type ArPayStatus = 'UNPAID' | 'PAID'

export interface ArLedgerLine {
  id?: number
  si_number: number
  si_date: string
  customer_code: string
  company: string
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  si_amount: number
  return_amount: number
  pay_amount: number
  balance: number
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  payment_method: string | null
}

export interface ArLedger {
  id: number
  collector_code: string
  collector_name: string | null
  route_id: number | null
  route?: { id: number; name: string }
  total_si: number
  total_collection: number
  status: ArStatus
  items: ArLedgerLine[]
  created_at: string
  updated_at: string
}

export interface ArLedgerCreatePayload {
  collector_code: string
  collector_name: string | null
  route_id: number | null
  si_nos: number[]
}

export interface ArLedgerUpdatePayload {
  collector_code: string
  collector_name: string | null
  route_id: number | null
}

export interface ArLedgerPaymentPayload {
  payment_method: string
  amount: number
  pay_ref_no: string
  pay_ref_date: string
}
