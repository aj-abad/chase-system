import type { RemittancePayload } from '../types/remittance'

export function useRemittanceMutations() {
  return useDocumentMutations<RemittancePayload>({ endpoint: 'remittances' })
}
