import type { Supplier } from '../types/supplier'

export function useSupplierMutations() {
  return useEntityMutations<Partial<Supplier>>('suppliers')
}
