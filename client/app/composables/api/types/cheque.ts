/** Document workflow — the subset a cheque uses. */
export type ChequeDocStatus = "OPEN" | "POSTED" | "CANCELLED";

/** Physical clearing lifecycle, independent of the document workflow. */
export type ChequeClearingStatus = "ON_HAND" | "DEPOSITED" | "CLEARED" | "BOUNCED" | null;

export type ChequeType = "CURRENT" | "POSTDATED" | null;

/** One sales invoice that a cheque (partly) pays. */
export interface ChequeApplication {
  id: number;
  cheque_id: number;
  sales_invoice_id: number | null;
  si_number: string | null;
  amount: number;
}

/**
 * A received customer cheque tracked in the AR cheque register. Header carries
 * identity + dates + clearing state; `applications` allocate it across SIs.
 */
export interface Cheque {
  id: number;
  ar_payment_item_id: number | null;
  legacy_doc_no: number | null;
  cheque_no: string | null;
  customer_id: number | null;
  customer?: { id: number; name: string; code: string };
  bank: string | null;

  cheque_date: string | null;
  maturity_date: string | null;
  received_date: string | null;

  amount: number;
  applied_amount: number;
  cheque_type: ChequeType;
  status: ChequeClearingStatus;

  depository_account: string | null;
  deposited_date: string | null;
  cleared_date: string | null;
  bounced_date: string | null;
  bounce_reason: string | null;
  replacement_cheque_id: number | null;

  remarks: string | null;
  cancelled_reason: string | null;

  doc_status_id: number | null;
  doc_status_name: ChequeDocStatus | null;
  created_at: string;
  updated_at: string;
  created_by?: string;

  applications?: ChequeApplication[];
}

export interface ChequeApplicationPayload {
  si_number: string;
  amount: number;
}

export interface ChequePayload {
  cheque_no: string | null;
  customer_id: number | null;
  bank: string | null;
  cheque_date: string | null;
  maturity_date: string | null;
  received_date: string | null;
  amount: number;
  remarks: string | null;
  applications: ChequeApplicationPayload[];
}
