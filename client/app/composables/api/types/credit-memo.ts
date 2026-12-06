import type { PayStatusName, SimpleDocStatus } from './common'

export interface CreditMemoItem {
  id?: number
  item_id: number | null
  item_code?: string
  item_description: string
  return_type: 'B.O.' | 'GOOD' | 'LOOSE' | null
  uom: string
  qty: number
  price: number
  amount: number
  gross: number
  vat: number
  discount_1: number
  discount_2: number
  discount_3: number
  discount_4: number
  discount_5: number
  discount_additional: number
  item?: { code: string }
}

export interface CreditMemo {
  id: number
  cm_date: string
  customer_id: number | null
  doc_type: string
  si_number: number | null
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  location: string
  remarks: string
  percent_discount_1: number
  percent_discount_2: number
  percent_discount_3: number
  percent_discount_4: number
  percent_discount_5: number
  additional_discount: number
  doc_status_id: number | null
  doc_status_name: SimpleDocStatus | null
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  items: CreditMemoItem[]
  created_at: string
  updated_at: string
}

/**
 * A return line references an invoice line (si_rec_no) — the server derives the
 * item, uom, price and discounts from the originating SI line, so the client
 * only sends which line, how much, and the restock disposition.
 */
export interface CreditMemoItemPayload {
  si_rec_no: number
  qty: number
  return_type: 'B.O.' | 'GOOD' | 'LOOSE'
}

export interface CreditMemoPayload {
  cm_date: string
  customer_id: number | null
  doc_type: string
  si_number: number | null
  salesman_id: number | null
  location?: string
  remarks?: string
  items?: CreditMemoItemPayload[]
}
