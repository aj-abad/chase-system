import type { CashierSwitchingPayload } from '../types/cashier-switching'

export function useCashierSwitchingMutations() {
  return useDocumentMutations<CashierSwitchingPayload>({ endpoint: 'cashier-switchings' })
}
