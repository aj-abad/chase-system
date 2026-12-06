import type { LocationTransferPayload } from '../types/location-transfer'

export function useLocationTransferMutations() {
  return useDocumentMutations<LocationTransferPayload>({ endpoint: 'location-transfers' })
}
