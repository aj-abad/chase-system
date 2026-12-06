export interface TransferOutItemPayload {
  item_id: number | null
  item_code?: string
  item_description?: string | null
  qty: number
  uom: string | null
  conversion: number
  item_price?: number
}

export interface TransferOutPayload {
  doc_date: string
  location?: string | null
  /** The party: a supplier (legacy "branch" = the supplier list), or a branch for the warehouse. */
  supplier_id?: number | null
  branch_id?: number | null
  branch_location?: string | null
  ref_no?: string
  ref_date?: string | null
  remarks?: string
  items?: TransferOutItemPayload[]
}
