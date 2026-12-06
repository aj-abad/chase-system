import type { MiscStockOutPayload } from '../types/misc-stock-out'

export function useMiscStockOutMutations() {
  return useDocumentMutations<MiscStockOutPayload>({ endpoint: 'misc-stock-outs' })
}
