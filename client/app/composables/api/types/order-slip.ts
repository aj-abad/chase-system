import type { DocumentStatus, OrderSlipDocStatus, PayStatusName } from './common'

export interface RelatedPicklist {
  id: number
  doc_status_name: DocumentStatus | null
  picklist_date: string | null
}

export interface RelatedWarehouseManifestDocument {
  id: number
  doc_status_name: DocumentStatus | null
  doc_date: string | null
}

export interface RelatedSalesInvoice {
  id: number
  doc_status_name: DocumentStatus | null
  si_date: string | null
  si_number: string | null
}

export interface OrderSlipItem {
  id?: number
  item_id: number | null
  item_code?: string
  item_description: string
  qty: number
  uom: string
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
  item?: ItemUomConfig & { code: string }
}

/** Item tier-config fields the client needs to compute available UOMs. */
export interface ItemUomConfig {
  piece_barcode?: string | null
  case_barcode?: string | null
  case_conversion?: number | string | null
  whole_barcode?: string | null
  whole_conversion?: number | string | null
}

export interface OrderSlip {
  id: number
  os_date: string
  delivery_date: string | null
  customer_id: number | null
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  vehicle: string
  vehicle_description: string
  terms: number
  location: string
  ref_no: string
  ref_date: string | null
  remarks: string
  doc_status_id: number | null
  doc_status_name: OrderSlipDocStatus | null
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  pay_type: 'CASH' | 'CREDIT' | null
  company?: string
  os_amount?: number
  items: OrderSlipItem[]
  picklists?: RelatedPicklist[]
  warehouseManifestDocuments?: RelatedWarehouseManifestDocument[]
  salesInvoices?: RelatedSalesInvoice[]
  created_at: string
  updated_at: string
  created_by?: string
  cancelled_reason?: string | null
}

export interface OrderSlipItemPayload {
  item_id: number | null
  item_code?: string
  item_description?: string
  qty: number
  uom: string
  price: number
  discount_1: number
  discount_2: number
  discount_3: number
  discount_4: number
  discount_5: number
  discount_additional: number
  amount?: number
  gross?: number
  vat?: number
  /** Carried client-side for UOM filtering; never sent to the server. */
  item?: ItemUomConfig & Record<string, any>
}

export interface OrderSlipPayload {
  os_date: string
  delivery_date: string | null
  customer_id: number | null
  salesman_id: number | null
  vehicle: string
  vehicle_description: string
  terms: number
  location: string
  ref_no: string
  ref_date: string | null
  remarks: string
  items: OrderSlipItemPayload[]
}
