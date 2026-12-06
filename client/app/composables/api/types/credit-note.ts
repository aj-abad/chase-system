import type { DocumentStatus, PayStatusName, SimpleDocStatus } from './common'

/** Credit notes transition OPEN → POSTED | CANCELLED (drafts are OPEN + is_draft=YES). */
export type CreditNoteDocStatus = SimpleDocStatus

/** A relation eager-loaded on show — links by code, not RMS FK. */
export interface RelatedCnCustomer {
  id: number
  legacy_code: string
  name: string | null
}
export interface RelatedSite {
  id: number
  site_code: string
}
export interface RelatedPrincipal {
  id: number
  principal_code: string
}
export interface RelatedProgram {
  id: number
  program_code: string
  description: string | null
}

export interface CreditNoteItem {
  id?: number
  sequence_no: number | null
  credit_date: string | null
  description: string
  amount: number
}

export interface CreditNote {
  id: number
  legacy_doc_no: string | null
  legacy_cn_id?: number | null
  credit_date: string | null
  doc_date: string | null
  customer_code: string | null
  customer_id: number | null
  total_amount: number
  site_code: string | null
  principal_code: string | null
  program_code: string | null
  prepared_by: string | null
  title_1: string | null
  title_2: string | null
  title_3: string | null
  title_4: string | null
  printed_copy: number | null
  is_draft: 'YES' | 'NO' | string | null
  doc_status_id: number | null
  doc_status_name: CreditNoteDocStatus | DocumentStatus | null
  pay_status_id: number | null
  pay_status_name: PayStatusName | null
  cancelled_reason?: string | null
  unposted_reason?: string | null
  items: CreditNoteItem[]
  cnCustomer?: RelatedCnCustomer | null
  site?: RelatedSite | null
  principal?: RelatedPrincipal | null
  program?: RelatedProgram | null
  created_at: string
  updated_at: string
  created_by?: number
}

export interface CreditNoteItemPayload {
  id?: number
  sequence_no?: number | null
  credit_date?: string | null
  description?: string | null
  amount?: number
}

export interface CreditNotePayload {
  credit_date: string | null
  doc_date: string | null
  customer_code: string | null
  site_code: string | null
  principal_code: string | null
  program_code: string | null
  prepared_by: string | null
  title_1: string | null
  title_2: string | null
  title_3: string | null
  title_4: string | null
  items: CreditNoteItemPayload[]
}
