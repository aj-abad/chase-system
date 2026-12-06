import type { CreditMemoPayload } from '../types/credit-memo'

export function useCreditMemoMutations() {
  return useDocumentMutations<CreditMemoPayload>({ endpoint: 'credit-memos' })
}
