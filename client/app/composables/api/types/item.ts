export interface Item {
  id: number
  code: string
  lookup_code: string
  description: string
  short_description: string
  type: 'A' | 'B' | 'C' | 'O' | '1' | null
  department_id: number | null
  classification_id: number | null
  category_id: number | null
  sub_category_id: number | null
  inactive: boolean
  taxable: boolean
  track_inventory: boolean
  supplier_id: number | null
  supplier_cost: number | null
  piece_barcode: string
  piece_price_1: number | null
  piece_price_2: number | null
  piece_price_3: number | null
  piece_price_4: number | null
  case_barcode: string
  case_conversion: number | null
  case_price_1: number | null
  whole_barcode: string
  whole_conversion: number | null
  whole_price_1: number | null
  created_at: string
  updated_at: string
  [key: string]: any
}

export interface ItemBarcodeResult {
  item_id: number
  item_code: string
  description: string
  id?: number
  code?: string
  short_description?: string
}
