import { toValue } from "vue";
import { useMutation, useQueryClient } from "@tanstack/vue-query";
import type { MaybeRefOrGetter } from "vue";
import type { ScanResult } from "~/components/Scan/types";

/**
 * Endpoint-driven scan mutations for the shared /scan/[type]/[id] page. Generic
 * over transaction type — pass the registry endpoint (reactive, since the route
 * param drives it). Invalidation mirrors useDocumentMutations (`['crud',
 * endpoint]` for lists, `[endpoint, id]` for the single record).
 *
 * For committed-doc scanning (picklists) `scan` is the only write. Scan-to-create
 * modules (servicing) also `scanSession` (open a new empty doc to count into) and
 * `finishScan` (hand the finished count off to the office). Posting a document
 * still belongs to its own detail page (useDocumentMutations), not here.
 */
export function useScanMutations(endpoint: MaybeRefOrGetter<string>) {
  const { $api } = useNuxtApp();
  const queryClient = useQueryClient();

  const invalidate = (id?: number | string) => {
    const ep = toValue(endpoint);
    queryClient.invalidateQueries({ queryKey: ["crud", ep] });
    if (id) queryClient.invalidateQueries({ queryKey: [ep, String(id)] });
  };

  const scanMutation = useMutation({
    mutationFn: ({ id, barcode }: { id: number | string; barcode: string }) =>
      $api<ScanResult>(`/${toValue(endpoint)}/${id}/scan`, {
        method: "POST",
        body: { barcode },
      }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  // Open a fresh scan-to-create session. Returns the created document so the
  // caller can navigate to it. Response is the module's raw detail shape.
  const scanSessionMutation = useMutation({
    mutationFn: (body: Record<string, any> = {}) =>
      $api<any>(`/${toValue(endpoint)}/scan-session`, { method: "POST", body }),
    onSuccess: () => invalidate(),
  });

  // Picker → office hand-off: closes the count (e.g. SCAN_STAGED → COMPLETING).
  const finishScanMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api<any>(`/${toValue(endpoint)}/${id}/finish-scan`, { method: "POST" }),
    onSuccess: (_, id) => invalidate(id),
  });

  const clearMisscansMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/${toValue(endpoint)}/${id}/clear-misscans`, { method: "POST" }),
    onSuccess: (_, id) => invalidate(id),
  });

  // Name the team leader accountable for this session (ScanModule.requiresTeamLead).
  const teamLeadMutation = useMutation({
    mutationFn: ({ id, teamLeadId }: { id: number | string; teamLeadId: number }) =>
      $api(`/${toValue(endpoint)}/${id}/team-lead`, {
        method: "POST",
        body: { team_lead_id: teamLeadId },
      }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  // Close the scan into the document it produces (ScanModule.release) — for a
  // picklist the WRR, which also releases the picklist itself.
  const releaseMutation = useMutation({
    mutationFn: ({ id, path }: { id: number | string; path: string }) =>
      $api<{ id: number }>(path, { method: "POST" }),
    onSuccess: (_, { id }) => {
      invalidate(id);
      queryClient.invalidateQueries({ queryKey: ["crud", "warehouse-manifests"] });
    },
  });

  return {
    scan: scanMutation.mutateAsync,
    isScanning: scanMutation.isPending,
    scanError: scanMutation.error,
    scanSession: scanSessionMutation.mutateAsync,
    isOpeningSession: scanSessionMutation.isPending,
    finishScan: finishScanMutation.mutateAsync,
    isFinishing: finishScanMutation.isPending,
    clearMisscans: clearMisscansMutation.mutateAsync,
    isClearingMisscans: clearMisscansMutation.isPending,
    setTeamLead: teamLeadMutation.mutateAsync,
    isSettingTeamLead: teamLeadMutation.isPending,
    teamLeadError: teamLeadMutation.error,
    release: releaseMutation.mutateAsync,
    isReleasing: releaseMutation.isPending,
    releaseError: releaseMutation.error,
  };
}
