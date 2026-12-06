import type { MiscStockInPayload } from '../types/misc-stock-in'

export function useMiscStockInMutations() {
  return useDocumentMutations<MiscStockInPayload>({ endpoint: 'misc-stock-ins' })
}
