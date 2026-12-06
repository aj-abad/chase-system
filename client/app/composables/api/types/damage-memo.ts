export interface DamageMemoItemPayload {
  item_id: number | null
  item_code?: string
  item_description?: string | null
  qty: number
  uom: string | null
  conversion: number
  price: number
  return_type: 'GOOD' | 'B.O.' | 'LOOSE'
  discount_1?: number
  discount_2?: number
  discount_3?: number
  discount_4?: number
  discount_5?: number
  discount_additional?: number
  amount?: number
  gross?: number
}

export interface DamageMemoPayload {
  doc_date: string
  supplier_id: number | null
  location?: string
  rr_no?: number | null
  ref_no?: string
  doc_type?: string
  remarks?: string
  items?: DamageMemoItemPayload[]
}
