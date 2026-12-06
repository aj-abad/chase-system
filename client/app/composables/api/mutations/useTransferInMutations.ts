import type { TransferInPayload } from '../types/transfer-in'

export function useTransferInMutations() {
  return useDocumentMutations<TransferInPayload>({ endpoint: 'transfer-ins' })
}
