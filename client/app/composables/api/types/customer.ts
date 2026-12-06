export interface Customer {
  id: number
  code: string
  name: string
  address_1: string
  address_2: string
  area_code: string
  zip_code: string
  contact: string
  email: string
  phone_1: string
  phone_2: string
  phone_3: string
  tin: string
  account_number: string
  remarks: string
  salesman_id: number | null
  customer_group_id: number | null
  customer_type_id: number | null
  area_name: string
  route_id: number | null
  route?: { id: number; name: string }
  price_matrix: number | null
  discount_1: number | null
  discount_2: number | null
  discount_3: number | null
  terms: number | null
  terms_description: string
  pay_type: 'CASH' | 'CREDIT' | ''
  credit_limit: number | null
  credit_balance: number
  credit_memo: number
  deposit: number
  status: string
  senior: boolean
  points_enabled: boolean
  credit_enabled: boolean
  wholesale: boolean
  discount_enabled: boolean
  invoicing: 'merged' | 'per_order' | null
  created_at: string
  updated_at: string
  [key: string]: any
}
