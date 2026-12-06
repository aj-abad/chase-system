import type { DocumentStatus, PayStatusName, SalesInvoiceDocStatus } from './common'

export interface RelatedOrderSlip {
  id: number
  doc_status_name: DocumentStatus | null
  os_date: string | null
}

export interface SalesInvoiceItem {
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
  discount_charge: string | null
  transaction_type: 'S' | 'D' | 'R' | null
  item?: { code: string }
}

export interface SalesInvoice {
  id: number
  doc_date: string
  os_date: string
  os_number: number | null
  delivery_date: string | null
  customer_id: number | null
  customer?: { id: number; name: string }
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  company?: string
  si_amount?: number
  vehicle: string
  vehicle_description: string
  terms: number
  location: string
  ref_no: string
  remarks: string
  percent_discount_1: number
  percent_discount_2: number
  percent_discount_3: number
  percent_discount_4: number
  percent_discount_5: number
  additional_discount: number
  discount_charge: string | null
  doc_status_id: number | null
  doc_status_name: SalesInvoiceDocStatus | null
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  pay_type: 'CASH' | 'CREDIT' | null
  si_number: string | null
  si_date: string | null
  due_date: string | null
  cancelled_reason?: string | null
  items: SalesInvoiceItem[]
  orderSlip?: RelatedOrderSlip | null
  created_at: string
  updated_at: string
  created_by?: string
}

export interface SalesInvoiceItemPayload {
  item_id: number | null
  qty: number
  uom: string
  price: number
  discount_1: number
  discount_2: number
  discount_3: number
  discount_4: number
  discount_5: number
  discount_additional: number
  discount_charge: string | null
  transaction_type: 'S' | 'D' | 'R'
  amount?: number
  gross?: number
}

export interface SalesInvoicePayload {
  doc_date: string
  os_date: string
  delivery_date: string | null
  customer_id: number | null
  salesman_id: number | null
  vehicle: string
  vehicle_description: string
  terms: number
  location: string
  ref_no: string
  remarks: string
  percent_discount_1: number
  percent_discount_2: number
  percent_discount_3: number
  percent_discount_4: number
  percent_discount_5: number
  additional_discount: number
  discount_charge: string | null
  items: SalesInvoiceItemPayload[]
}
