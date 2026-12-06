import type { StockAdjustmentPayload } from '../types/stock-adjustment'

export function useStockAdjustmentMutations() {
  return useDocumentMutations<StockAdjustmentPayload>({ endpoint: 'stock-adjustments' })
}
