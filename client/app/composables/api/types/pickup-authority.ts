import type { DocumentStatus, PayStatusName } from './common'

/** OPEN → POSTED | PRINTED | CANCELLED — the subset a pickup authority uses. */
export type PickupAuthorityDocStatus = 'OPEN' | 'POSTED' | 'PRINTED' | 'CANCELLED'

/** Return type per line, mirroring the header doc_type vocabulary. */
export type ReturnType = 'B.O.' | 'GOOD' | 'LOOSE'

/** A credit memo generated from this pickup authority (linked via FK). */
export interface RelatedCreditMemo {
  id: number
  doc_status_name: DocumentStatus | null
  cm_date: string | null
  cm_amount: number | null
}

export interface PickupAuthorityItem {
  id?: number
  item_id: number | null
  item_code?: string
  item_description: string
  ret_type: ReturnType | null
  uom: string
  qty: number
  price: number
  amount: number
  gross: number
  vat: number
  disc_1: number
  disc_2: number
  disc_3: number
  disc_4: number
  disc_5: number
  item?: { code: string }
}

export interface PickupAuthority {
  id: number
  doc_date: string
  doc_type: ReturnType | null
  customer_id: number | null
  customer?: { id: number; name: string }
  salesman_id: number | null
  salesman?: { id: number; name: string }
  location: string | null
  ref_no: string | null
  ref_date: string | null
  si_number: number | null
  si_date: string | null
  due_date: string | null
  remarks: string | null
  doc_status_id: number | null
  doc_status_name: PickupAuthorityDocStatus | DocumentStatus | null
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  // Header discounts (cascading 5-tier + flat additional).
  pdisc_1: number
  pdisc_2: number
  pdisc_3: number
  pdisc_4: number
  pdisc_5: number
  additional_disc: number
  // Recalculated totals.
  gross_amount?: number
  item_amount?: number
  disc_amount?: number
  cm_amount?: number
  cm_vat?: number
  items: PickupAuthorityItem[]
  credit_memos?: RelatedCreditMemo[]
  created_at: string
  updated_at: string
  created_by?: string
  cancelled_reason?: string | null
}

export interface PickupAuthorityItemPayload {
  id?: number
  item_id: number | null
  item_code?: string
  item_description?: string
  ret_type: ReturnType | null
  uom: string
  qty: number
  price: number
  disc_1: number
  disc_2: number
  disc_3: number
  disc_4: number
  disc_5: number
  amount?: number
  gross?: number
  vat?: number
}

export interface PickupAuthorityPayload {
  doc_date: string
  doc_type: ReturnType | null
  customer_id: number | null
  salesman_id: number | null
  location: string | null
  ref_no: string | null
  ref_date: string | null
  si_number: number | null
  si_date: string | null
  due_date: string | null
  remarks: string | null
  pdisc_1: number
  pdisc_2: number
  pdisc_3: number
  pdisc_4: number
  pdisc_5: number
  additional_disc: number
  items: PickupAuthorityItemPayload[]
}
