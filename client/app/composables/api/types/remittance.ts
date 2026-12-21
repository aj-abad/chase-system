import type { SimpleDocStatus } from './common'

export interface RemittanceChequeItem {
  id?: number
  payment_type: string
  bank: string | null
  account_no: string | null
  account_name: string | null
  check_no: string
  check_date: string | null
  amount: number
  customer_code: string | null
  company: string | null
}

export interface Remittance {
  id: number
  pr_date: string
  rs_type: string
  ref_no: number | null
  arl_no: number | null
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  salesman_name: string | null
  ar_manager_code: string
  ar_manager_name: string
  transaction_type: string
  remarks: string
  cash: number
  cheque: number
  pr_amount: number
  denom_1000: number
  denom_500: number
  denom_200: number
  denom_100: number
  denom_50: number
  denom_20: number
  denom_10: number
  denom_5: number
  denom_1: number
  denom_coins: number
  doc_status_id: number | null
  doc_status_name: SimpleDocStatus | null
  deposit_tag: boolean
  items: RemittanceChequeItem[]
  created_at: string
  updated_at: string
}

export interface RemittanceChequeItemPayload {
  payment_type: string
  bank: string | null
  account_no: string | null
  account_name: string | null
  check_no: string
  check_date: string | null
  amount: number
  customer_code: string | null
  company: string | null
}

export interface RemittancePayload {
  pr_date: string
  rs_type: string
  ref_no: number | null
  arl_no: number | null
  salesman_id: number | null
  ar_manager_code: string
  ar_manager_name: string
  transaction_type: string
  remarks: string
  cash: number
  cheque: number
  pr_amount: number
  denom_1000: number
  denom_500: number
  denom_200: number
  denom_100: number
  denom_50: number
  denom_20: number
  denom_10: number
  denom_5: number
  denom_1: number
  denom_coins: number
  items: RemittanceChequeItemPayload[]
}
