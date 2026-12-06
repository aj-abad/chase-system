import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { CreateResponse } from '~/composables/api/types/common'
import type { PicklistPayload, PicklistUpdatePayload, ScanResult } from '../types/picklist'

export function usePicklistMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ['crud', 'picklists'] })
    if (id) queryClient.invalidateQueries({ queryKey: ['picklists', String(id)] })
  }

  const createMutation = useMutation({
    mutationFn: (payload: PicklistPayload) =>
      $api<CreateResponse>('/picklists', { method: 'POST', body: payload }),
    onSuccess: () => invalidate(),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: PicklistUpdatePayload }) =>
      $api(`/picklists/${id}`, { method: 'PUT', body: payload }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const postMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/picklists/${id}/post`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  const scanMutation = useMutation({
    mutationFn: ({ id, barcode }: { id: number | string; barcode: string }) =>
      $api<ScanResult>(`/picklists/${id}/scan`, { method: 'POST', body: { barcode } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  // Reset over-scanned lines back to their ordered qty, clearing the misscan
  // discrepancy. The backend broadcasts EntityChanged so the live scan device
  // refetches and re-enables scanning.
  const clearMisscansMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/picklists/${id}/clear-misscans`, { method: 'POST' }),
    onSuccess: (_, id) => invalidate(id),
  })

  // The team leader accountable for a picking session, named at the scan
  // station before the first beep (legacy asks for it the same way) and carried
  // onto the release. Needs only the `scan` permission, unlike a header edit.
  const teamLeadMutation = useMutation({
    mutationFn: ({ id, teamLeadId }: { id: number | string; teamLeadId: number }) =>
      $api(`/picklists/${id}/team-lead`, { method: 'POST', body: { team_lead_id: teamLeadId } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  // Close the pick: create the WRR from what was scanned, which releases the
  // picklist and gives the office something to invoice.
  const releaseMutation = useMutation({
    mutationFn: ({ id, teamLeadId }: { id: number | string; teamLeadId?: number | null }) =>
      $api<{ id: number }>(`/warehouse-manifests/from-picklist/${id}`, {
        method: 'POST',
        body: teamLeadId ? { team_lead_id: teamLeadId } : {},
      }),
    onSuccess: (_, { id }) => {
      invalidate(id)
      queryClient.invalidateQueries({ queryKey: ['crud', 'warehouse-manifests'] })
    },
  })

  const unpostMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/picklists/${id}/unpost`, { method: 'POST', body: { unposted_reason: reason } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  const cancelMutation = useMutation({
    mutationFn: ({ id, reason }: { id: number | string; reason: string }) =>
      $api(`/picklists/${id}/cancel`, { method: 'POST', body: { cancelled_reason: reason } }),
    onSuccess: (_, { id }) => invalidate(id),
  })

  return {
    create: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    createError: createMutation.error,
    update: updateMutation.mutateAsync,
    isUpdating: updateMutation.isPending,
    updateError: updateMutation.error,
    post: postMutation.mutateAsync,
    isPosting: postMutation.isPending,
    postError: postMutation.error,
    scan: scanMutation.mutateAsync,
    isScanning: scanMutation.isPending,
    scanError: scanMutation.error,
    clearMisscans: clearMisscansMutation.mutateAsync,
    isClearingMisscans: clearMisscansMutation.isPending,
    clearMisscansError: clearMisscansMutation.error,
    setTeamLead: teamLeadMutation.mutateAsync,
    isSettingTeamLead: teamLeadMutation.isPending,
    release: releaseMutation.mutateAsync,
    isReleasing: releaseMutation.isPending,
    releaseError: releaseMutation.error,
    unpost: unpostMutation.mutateAsync,
    isUnposting: unpostMutation.isPending,
    unpostError: unpostMutation.error,
    cancel: cancelMutation.mutateAsync,
    isCancelling: cancelMutation.isPending,
    cancelError: cancelMutation.error,
  }
}
