import type { DocumentStatus } from './common'
import type { ItemUomConfig } from './order-slip'

export interface VanLoadingLine {
  id?: number
  line_number?: number
  item_id: number | null
  item_code?: string
  item_description: string
  qty: number
  /** The load check's count against `qty` (see the van-loading scan module). */
  scanned_qty?: number
  uom: string
  conversion: number
  van_unit_price: number
  van_invoice_price: number
  van_unit_cost: number
  van_invoice_cost: number
  location?: string | null
  item?: ItemUomConfig & { code?: string; supplier_id?: number | null; supplier?: { id: number; code: string | null; name: string } | null }
}

export interface VanLoadingReturn {
  id?: number
  line_number?: number
  item_id: number | null
  item_description: string | null
  out_qty: number
  in_qty: number
  out_uom?: string | null
  out_price?: number
  out_amount?: number
  in_amount?: number
}

export interface VanLoading {
  id: number
  status: DocumentStatus | null
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  delivery_date: string | null
  location: string | null
  vehicle: string | null
  vehicle_desc: string | null
  area: string | null
  route: number | null
  remarks: string | null
  loaded_qty: number
  loaded_value: number
  loaded_cost: number
  sold_qty: number
  sold_value: number
  return_amount: number
  return_cost: number
  lines: VanLoadingLine[]
  returns: VanLoadingReturn[]
  created_at: string
  updated_at: string
  created_by?: string
  cancelled_reason?: string | null
}

export interface VanLoadingLinePayload {
  id?: number
  item_id: number | null
  item_code?: string
  item_description?: string
  qty: number
  uom: string
  conversion?: number
  van_unit_price: number
  van_unit_cost?: number
  /** Carried client-side for UOM filtering; never sent to the server. */
  item?: ItemUomConfig & Record<string, any>
}

export interface VanLoadingPayload {
  salesman_id: number | null
  delivery_date: string | null
  location: string | null
  vehicle?: string | null
  vehicle_desc?: string | null
  area?: string | null
  route?: number | null
  remarks?: string | null
  items: VanLoadingLinePayload[]
}

export interface VanLoadingReturnPayload {
  item_id: number | null
  in_qty: number
}
