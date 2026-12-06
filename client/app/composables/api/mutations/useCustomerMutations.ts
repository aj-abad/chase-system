import type { Customer } from '../types/customer'

export function useCustomerMutations() {
  return useEntityMutations<Partial<Customer>>('customers')
}
