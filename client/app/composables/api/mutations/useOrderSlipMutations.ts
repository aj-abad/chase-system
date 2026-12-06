import type { OrderSlipPayload } from '../types/order-slip'

export function useOrderSlipMutations() {
  return {
    ...useDocumentMutations<OrderSlipPayload>({ endpoint: 'order-slips' }),
  }
}
