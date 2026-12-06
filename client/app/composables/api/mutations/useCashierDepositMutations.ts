import type { CashierDepositPayload } from '../types/cashier-deposit'

export function useCashierDepositMutations() {
  return useDocumentMutations<CashierDepositPayload>({ endpoint: 'cashier-deposits' })
}
