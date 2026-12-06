export interface WrrLineItem {
  id: number
  line_number: number
  item_description: string
  uom: string
  qty: number
  price: number
  amount: number
  gross: number
  /** Editable on an OPEN release via the Invoice Item List. */
  discount_1?: number
  discount_2?: number
  discount_3?: number
  discount_additional?: number
  /** Who shoulders the line discount (legacy DISCTAG). */
  discount_charge?: 'INHOUSE' | 'SUPPLIER' | null
  location?: string | null
  transaction_type?: string | null
  item?: { code: string; case_conversion?: number; whole_conversion?: number }
}

export interface WrrDocument {
  id: number
  company: string
  os_number: number
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  si_amount: number
  si_number: string | null
  gross_amount: number
  line_items: WrrLineItem[]
}

export interface WarehouseManifest {
  id: number
  picklist_no: number
  team_lead_id: number | null
  team_lead_name: string | null
  team_leader?: { id: number; name: string; code: string | null }
  doc_status_name?: string | null
  do_ref_no: string | null
  rs_ref_no: string | null
  documents: WrrDocument[]
  created_at: string
  updated_at: string
}
