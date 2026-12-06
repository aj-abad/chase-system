export interface MiscStockOutItemPayload {
  item_id: number | null
  item_code?: string
  item_description?: string | null
  qty: number
  uom: string | null
  conversion: number
  item_price?: number
}

export interface MiscStockOutPayload {
  doc_date: string
  location?: string | null
  ref_no?: string
  ref_date?: string | null
  remarks?: string
  items?: MiscStockOutItemPayload[]
}
