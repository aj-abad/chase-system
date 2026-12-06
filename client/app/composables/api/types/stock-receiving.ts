import type { SimpleDocStatus } from './common'

export interface StockReceivingItem {
  id?: number
  item_id: number | null
  item_description: string | null
  qty: number
  uom: string | null
  conversion: number
  rr_unit_cost: number
  rr_gross_cost: number
  rr_item_cost?: number
  net_cost?: number
  discount_1: number
  discount_2: number
  discount_3: number
  discount_4: number
  discount_5: number
  discount_additional: number
  supplier_id: number | null
  location: string | null
}

export interface StockReceiving {
  id: number
  ref_no: string
  rr_date: string
  supplier_id: number | null
  supplier?: { id: number; name: string; code: string }
  location: string
  po_number: number | null
  terms: number
  doc_type: string
  vat_type: string
  remarks: string
  rr_amount: number
  rr_vat: number
  rr_qty: number
  doc_status_id: number | null
  doc_status_name: SimpleDocStatus | null
  items: StockReceivingItem[]
  created_at: string
  updated_at: string
}

export interface StockReceivingItemPayload {
  item_id: number | null
  item_description: string | null
  qty: number
  uom: string | null
  conversion: number
  rr_unit_cost: number
  rr_gross_cost: number
  rr_item_cost?: number
  net_cost?: number
  discount_1: number
  discount_2: number
  discount_3: number
  discount_4: number
  discount_5: number
  discount_additional: number
  supplier_id: number | null
  location: string | null
}

export interface StockReceivingPayload {
  rr_date: string
  ref_no: string
  supplier_id: number | null
  location: string
  po_number: number | null
  terms: number
  doc_type: string
  vat_type: string
  remarks: string
  items: StockReceivingItemPayload[]
}
