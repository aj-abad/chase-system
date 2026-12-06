import type { CashierDepositDocStatus } from './common'

export interface LinkedRemittance {
  id: number
  pr_date: string
  salesman_id: number | null
  salesman?: { id: number; name: string; code: string }
  cash: number
  cheque: number
  pr_amount: number
}

/** A cheque banked on a deposit — the cheque side of the slip. */
export interface BankedCheque {
  id: number
  cheque_no: string
  bank: string | null
  cheque_type: string | null
  status: string | null
  amount: number
  customer?: { id: number, name: string, code: string } | null
}

/** The note count on a cash deposit (legacy TPRX026's Cash Deposit Entry). */
export interface DepositDenominations {
  denom_1000?: number | null
  denom_500?: number | null
  denom_200?: number | null
  denom_100?: number | null
  denom_50?: number | null
  denom_20?: number | null
  denom_coins?: number | null
}

export interface CashierDeposit extends DepositDenominations {
  id: number
  deposit_date: string
  deposit_account: string
  deposit_type: string
  deposit_reference: string
  amount: number
  remarks: string | null
  doc_status_id: number | null
  doc_status_name: CashierDepositDocStatus | null
  remittances: LinkedRemittance[]
  cheques: BankedCheque[]
  created_at: string
  updated_at: string
}

export interface CashierDepositPayload extends DepositDenominations {
  deposit_date: string
  deposit_account: string
  deposit_type: string
  deposit_reference: string
  amount: number
  remarks?: string | null
  /** Cash deposits draw on remittance slips; cheque deposits on the register. */
  remittance_ids?: number[]
  cheque_ids?: number[]
}
