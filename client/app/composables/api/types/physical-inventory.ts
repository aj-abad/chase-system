export interface PhysicalInventoryItemPayload {
  id?: number
  item_id: number | null
  item_code?: string
  item_description?: string | null
  // Point-in-time snapshot captured at create/post — read-only after posting.
  system_qty?: number | null
  counted_qty: number
  variance?: number | null
  uom: string | null
  conversion?: number
  count_uom?: string | null
  count_conversion?: number | null
  final_count?: number | null
  unit_cost?: number | null
  unit_price?: number | null
  supplier_id?: number | null
}

export interface PhysicalInventoryPayload {
  doc_date: string
  location?: string | null
  supplier_id?: number | null
  department?: number | null
  remarks?: string
  items?: PhysicalInventoryItemPayload[]
}
