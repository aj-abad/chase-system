import type { DocumentStatus, PayStatusName } from './common'
import type { ItemUomConfig } from './order-slip'

export interface ServicingOrderLine {
  id?: number
  line_number?: number
  item_id: number | null
  item_code?: string
  item_description: string
  qty: number
  uom: string
  conversion: number
  price: number | null
  amount: number | null
  gross: number | null
  vat: number | null
  discount_1?: number
  discount_2?: number
  discount_3?: number
  discount_4?: number
  discount_5?: number
  discount_additional?: number
  service_code: number | null
  service_percent: number | null
  service_additional: number | null
  service_amount: number | null
  serial_no?: string | null
  lot_no?: string | null
  expiry?: string | null
  with_serial?: boolean
  with_expiry?: boolean
  return_type?: string | null
  scanned_qty?: number | null
  item?: ItemUomConfig & { code?: string }
}

export interface ServicingOrder {
  id: number
  source: 'formal' | 'scan'
  dm_date: string
  doc_type: string | null
  doc_status_name: DocumentStatus | null
  pay_status_name: PayStatusName | null
  supplier_id: number | null
  supplier_name: string | null
  supplier_hint: string | null
  customer_id: number | null
  customer_name: string | null
  company: string | null
  location: string | null
  price_level: number | null
  remarks: string | null
  picker: string | null
  ref_no: string | null
  discount_code: number | null
  percent_discount_1: number | null
  percent_discount_2: number | null
  percent_discount_3: number | null
  percent_discount_4: number | null
  percent_discount_5: number | null
  additional_discount: number | null
  gross_amount: number | null
  dm_amount: number | null
  dm_vat: number | null
  dm_qty: number | null
  lines: ServicingOrderLine[]
  supplier?: { id: number; name: string; code: string }
  customer?: { id: number; name: string; code: string }
  completed_at: string | null
  cancelled_reason: string | null
  created_at: string
  updated_at: string
}

export interface ServicingOrderSummary {
  gross_amount: number
  total_service_charge: number
  dm_amount: number
  dm_vat: number
  supplier_owes: number
  company_keeps: number
}

export interface ServicingOrderResponse {
  order: ServicingOrder
  summary: ServicingOrderSummary
}

/** A formal create/update line. */
export interface ServicingLinePayload {
  id?: number
  item_code: string
  qty: number
  uom: string
  price: number
  svc_code: number
  svc_percentage?: number
  svc_flat_amount?: number
  disc_code?: number
  discount_1?: number
  discount_2?: number
  discount_3?: number
  discount_4?: number
  discount_5?: number
  discount_additional?: number
  return_type?: string | null
  serial_no?: string | null
  lot_no?: string | null
  expiry?: string | null
}

export interface ServicingOrderPayload {
  dm_date: string
  supplier_code: string
  customer_code: string
  location?: string
  /** 'DEBIT MEMO' bills the supplier; 'RETURN ONLY' moves goods back unbilled. */
  doc_type?: string | null
  price_level?: number | null
  remarks?: string | null
  picker?: string | null
  ref_no?: string | null
  discount_code?: number | null
  pdisc1?: number
  pdisc2?: number
  pdisc3?: number
  pdisc4?: number
  pdisc5?: number
  additional_disc?: number
  lines: ServicingLinePayload[]
}

/** A scan-completion line (qty/uom/item are immutable — only price + svc). */
export interface ServicingCompleteLinePayload {
  id: number
  price: number
  svc_code: number
  svc_percentage?: number
  svc_flat_amount?: number
  disc_code?: number
  discount_1?: number
  discount_2?: number
  discount_3?: number
  discount_4?: number
  discount_5?: number
  discount_additional?: number
}

export interface ServicingCompletePayload {
  customer_code: string
  supplier_code: string
  price_level?: number | null
  remarks?: string | null
  pdisc1?: number
  pdisc2?: number
  pdisc3?: number
  pdisc4?: number
  pdisc5?: number
  additional_disc?: number
  lines: ServicingCompleteLinePayload[]
}
