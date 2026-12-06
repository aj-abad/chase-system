import { useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'
import { computed, toValue } from 'vue'

/** One selectable row on the on-hand browse — a remittance slip or a cheque. */
export interface OnHandRow {
  id: number
  [key: string]: any
}

export interface OnHandResponse {
  deposit_type: 'Cash' | 'Cheque'
  data: OnHandRow[]
  totals: { count: number, amount: number }
}

/**
 * Legacy's GetOnHand (TPRX015/027) — what the cashier can still bank. The cash
 * side is posted, untagged remittance slips; the cheque side is the register's
 * on-hand, matured, unbanked cheques. Which one comes back is the deposit's own
 * type, because a bank takes them on separate slips.
 */
export function useDepositOnHandQuery(
  depositType: MaybeRef<string>,
  enabled: MaybeRef<boolean> = true,
) {
  const { $api } = useNuxtApp()
  const type = computed(() => (toValue(depositType) === 'Cheque' ? 'Cheque' : 'Cash'))

  return useQuery<OnHandResponse>({
    queryKey: computed(() => ['cashier-deposits', 'on-hand', type.value]),
    queryFn: () => $api<OnHandResponse>('/cashier-deposits/on-hand', { params: { deposit_type: type.value } }),
    enabled: computed(() => !!toValue(enabled)),
  })
}
