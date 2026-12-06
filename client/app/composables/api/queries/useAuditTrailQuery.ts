import { toValue, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import type { MaybeRefOrGetter } from 'vue'
import type { AuditTrailResponse } from '../types/audit-trail'

/**
 * Fetch an entity's audit history (creator, timestamps, event trail).
 *
 * Canonical backend shape: `GET /{endpoint}/{id}/audit-trails`.
 * Keyed by endpoint + id so it invalidates alongside the record's list
 * cache when `useRealtimeInvalidation` fires on that entity.
 */
export function useAuditTrailQuery(endpoint: string, id: MaybeRefOrGetter<number | string>) {
  const { $api } = useNuxtApp()
  const resolvedId = computed(() => toValue(id))
  return useQuery<AuditTrailResponse>({
    queryKey: [endpoint, resolvedId, 'audit-trails'],
    queryFn: () => $api<AuditTrailResponse>(`/${endpoint}/${toValue(resolvedId)}/audit-trails`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== 'new'),
  })
}
