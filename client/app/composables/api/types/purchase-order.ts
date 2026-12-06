import type { SimpleDocStatus } from './common'

export interface PurchaseOrderItem {
  id?: number
  item_id: number | null
  item_description: string | null
  qty: number
  uom: string | null
  conversion: number
  po_unit_cost: number
  po_item_cost: number
  rr_qty: number
  supplier_id: number | null
}

export interface PurchaseOrder {
  id: number
  ref_no: string
  doc_date: string
  supplier_id: number | null
  supplier?: { id: number; name: string; code: string }
  location: string
  terms: number
  payment_terms: string
  delivery_date: string
  remarks: string
  po_amount: number
  po_vat: number
  po_qty: number
  doc_status_id: number | null
  doc_status_name: SimpleDocStatus | null
  items: PurchaseOrderItem[]
  created_at: string
  updated_at: string
}

export interface PurchaseOrderItemPayload {
  item_id: number | null
  item_description: string | null
  qty: number
  uom: string | null
  conversion: number
  po_unit_cost: number
  supplier_id: number | null
}

export interface PurchaseOrderPayload {
  doc_date: string
  supplier_id: number | null
  location: string
  terms: number
  payment_terms: string
  delivery_date: string
  remarks: string
  items: PurchaseOrderItemPayload[]
}
