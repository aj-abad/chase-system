import { useEntityMutations } from "~/composables/api/mutations/useEntityMutations";

export function useCustomerDiscountMutations() {
  return useEntityMutations("customer-discounts");
}
