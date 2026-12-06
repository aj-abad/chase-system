import type { PhysicalInventoryPayload } from '../types/physical-inventory'

export function usePhysicalInventoryMutations() {
  return useDocumentMutations<PhysicalInventoryPayload>({ endpoint: 'physical-inventories' })
}
