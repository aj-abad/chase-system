export interface StockAdjustmentItemPayload {
  item_id: number | null
  item_code?: string
  item_description?: string | null
  qty: number
  uom: string | null
  conversion: number
  adjustment_type: string | null
  location?: string | null
  remarks?: string | null
}

export interface StockAdjustmentPayload {
  doc_date: string
  location?: string | null
  ref_no?: string
  ref_date?: string | null
  remarks?: string
  items?: StockAdjustmentItemPayload[]
}
