export interface LocationTransferItemPayload {
  item_id: number | null
  item_code?: string
  item_description?: string | null
  qty: number
  uom: string | null
  conversion: number
  item_price?: number
}

export interface LocationTransferPayload {
  doc_date: string
  from_location?: string | null
  to_location?: string | null
  ref_no?: string
  ref_date?: string | null
  remarks?: string
  items?: LocationTransferItemPayload[]
}
