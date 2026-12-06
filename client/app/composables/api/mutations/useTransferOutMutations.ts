import type { TransferOutPayload } from '../types/transfer-out'

export function useTransferOutMutations() {
  return useDocumentMutations<TransferOutPayload>({ endpoint: 'transfer-outs' })
}
