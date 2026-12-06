import type { VoucherPayload } from '../types/voucher'

export function useVoucherMutations() {
  return {
    ...useDocumentMutations<VoucherPayload>({ endpoint: 'vouchers' }),
  }
}
