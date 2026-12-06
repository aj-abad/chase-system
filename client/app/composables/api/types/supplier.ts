export interface Supplier {
  id: number
  code: string
  name: string
  address_street: string
  address_other: string
  zip_code: string
  email: string
  contact_person: string
  contact_position: string
  remarks: string
  phone_1: string
  phone_2: string
  phone_3: string
  terms: number | null
  discount_4: number | null
  discount_5: number | null
  discount_6: number | null
  discount_7: number | null
  min_order: number | null
  multiplier: number | null
  visit_frequency: number | null
  delivery_days: number | null
  status: string
  credit_limit: number | null
  credit_balance: number
  debit_memo: number
  created_at: string
  updated_at: string
  [key: string]: any
}
