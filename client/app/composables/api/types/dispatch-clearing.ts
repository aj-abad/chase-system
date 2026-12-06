export type DcStatus = "OPEN" | "POSTED" | "CANCELLED";

export interface DispatchClearingLine {
  id?: number;
  si_number: number | null;
  customer_code: string | null;
  company: string | null;
  ar_type: string | null;
  gross_amount: number | null;
  cash_amount: number | null;
  cm_amount: number | null;
  check_amount: number | null;
  cn_amount: number | null;
  unassigned_amount: number | null;
  /** The credit notes behind cn_amount. */
  credit_notes?: DispatchClearingCreditNote[];
}

export interface DispatchClearingCreditNote {
  id: number;
  credit_note_id: number;
  amount: number | string;
  credit_note?: { id: number; legacy_doc_no: string | null; credit_date: string | null; total_amount: number | string } | null;
}

export interface DispatchClearing {
  id: number;
  doc_date: string;
  delivery_date: string | null;
  location: string | null;
  wrr_doc: number | null;
  rs_doc: number | null;
  charge_doc: number | null;
  team_lead_id: number | null;
  team_lead_name: string | null;
  amount_wrr: number;
  amount_rs: number;
  amount_ar: number;
  amount_rcm: number;
  rs_cash: number;
  rs_check: number;
  amount_cash: number;
  amount_check: number;
  amount_cm: number;
  amount_cn: number;
  check_count: number;
  ar_count: number;
  forced_ar_count: number;
  offset_total: number;
  status: DcStatus;
  /** AR invoices currently surrendered to collection (appended on detail only). */
  is_surrendered?: boolean;
  cancelled_reason: string | null;
  items: DispatchClearingLine[];
  teamLeader?: { id: number; name: string; code: string };
  wrr?: { id: number; id: number };
  remittance?: { id: number; id: number };
  created_at: string;
  updated_at: string;
}

/** Create payload — the reconciliation lines are auto-filled from the WRR. */
export interface DispatchClearingPayload {
  doc_date: string;
  delivery_date?: string | null;
  location?: string | null;
  wrr_doc: number | null;
  rs_doc?: number | null;
  charge_doc?: number | null;
  team_lead_id: number | null;
}
