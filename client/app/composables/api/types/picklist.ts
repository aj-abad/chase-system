import type { PayStatusName, SimpleDocStatus } from './common'

export type PicklistType = 'delivery' | 'counter_sale'
export type Invoicing = 'merged' | 'per_order'

/**
 * Picklist lifecycle: OPEN → POSTED → PRINTED → RELEASED, or CANCELLED.
 * PRINTED/RELEASED/SCANNING were folded onto doc_status from the old
 * delivery-status axis, so the picklist status is wider than SimpleDocStatus.
 */
export type PicklistDocStatus = SimpleDocStatus | 'PRINTED' | 'RELEASED' | 'SCANNING'

export interface PicklistLine {
  id: number
  order_slip_id: number
  company: string
  doc_amount: number
  items_count: number
  volume: number | null
  weight: number | null
}

export interface PicklistScanItem {
  id: number
  item_id: number
  item_description: string
  uom: string
  ordered_qty: number
  scanned_qty: number
  item?: {
    code: string
    piece_barcode: string | null
    case_barcode: string | null
    whole_barcode: string | null
    supplier_id: number | null
    supplier?: {
      id: number
      code: string | null
      name: string
    } | null
  }
}

export interface Picklist {
  id: number
  picklist_date: string
  picklist_type: PicklistType
  invoicing: Invoicing | null
  vehicle: string
  picker: string | null
  team_lead_id: number | null
  team_lead_name: string | null
  team_leader?: { id: number; name: string; code: string | null } | null
  company: string | null
  doc_status_id: number | null
  doc_status_name: PicklistDocStatus | null
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  lines: PicklistLine[]
  scan_items: PicklistScanItem[]
  created_at: string
  updated_at: string
}

export interface PicklistPayload {
  picklist_date: string
  picklist_type: PicklistType
  invoicing: Invoicing | null
  picker: string | null
  team_lead_id: number | null
  customer_id: number | null
  salesman_id: number | null
  remarks: string
  order_slip_ids: number[]
}

// Partial header edit on an existing OPEN picklist. Structural fields
// (picklist_type, invoicing, customer_id, order_slip_ids) are locked
// post-creation because they drive line + scan-item construction.
export interface PicklistUpdatePayload {
  picklist_date?: string
  picker?: string | null
  team_lead_id?: number | null
}

export interface PicklistSelectedOs {
  id: number
  customer_name: string
  os_amount: number
  items_count?: number | null
  volume?: number | null
  weight?: number | null
}

export interface ScanResult {
  scan_item: PicklistScanItem
  warning?: string
}
