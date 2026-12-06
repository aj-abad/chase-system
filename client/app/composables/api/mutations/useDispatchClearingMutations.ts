import { useMutation, useQueryClient } from "@tanstack/vue-query";
import type { DispatchClearingPayload } from "../types/dispatch-clearing";

/**
 * Dispatch-clearing mutations: the canonical create/update/post/cancel/unpost
 * set (from useDocumentMutations) plus the TDO-specific verbs — fill (rebuild
 * the reconciliation lines from the WRR/RS) and AR surrender / un-surrender.
 */
export function useDispatchClearingMutations() {
  const { $api } = useNuxtApp();
  const queryClient = useQueryClient();
  const base = useDocumentMutations<DispatchClearingPayload>({ endpoint: "dispatch-clearings" });

  const invalidate = (id?: number | string) => {
    queryClient.invalidateQueries({ queryKey: ["crud", "dispatch-clearings"] });
    if (id) queryClient.invalidateQueries({ queryKey: ["dispatch-clearings", String(id)] });
  };

  const fillMutation = useMutation({
    mutationFn: (id: number | string) => $api(`/dispatch-clearings/${id}/fill`, { method: "POST" }),
    onSuccess: (_, id) => invalidate(id),
  });

  const surrenderMutation = useMutation({
    mutationFn: ({ id, arCode }: { id: number | string; arCode: string }) =>
      $api(`/dispatch-clearings/${id}/surrender`, { method: "POST", body: { ar_code: arCode } }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  const unsurrenderMutation = useMutation({
    mutationFn: (id: number | string) =>
      $api(`/dispatch-clearings/${id}/unsurrender`, { method: "POST" }),
    onSuccess: (_, id) => invalidate(id),
  });

  // The officer's call on which invoice carries a remittance shortfall:
  // tag one as A/R, or settle it again (legacy "Tag AR"). OPEN only.
  // Credit notes applied to an invoice (legacy "Assign CN"); the CN comes off
  // the invoice before the remittance is applied, like a credit memo.
  const applyCnMutation = useMutation({
    mutationFn: ({ id, lineId, creditNoteId, amount }: { id: number | string; lineId: number; creditNoteId: number; amount?: number }) =>
      $api(`/dispatch-clearings/${id}/lines/${lineId}/apply-cn`, { method: "POST", body: { credit_note_id: creditNoteId, amount } }),
    onSuccess: (_, { id }) => invalidate(id),
  });
  const unapplyCnMutation = useMutation({
    mutationFn: ({ id, lineId, applicationId }: { id: number | string; lineId: number; applicationId: number }) =>
      $api(`/dispatch-clearings/${id}/lines/${lineId}/unapply-cn`, { method: "POST", body: { application_id: applicationId } }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  const tagArMutation = useMutation({
    mutationFn: ({ id, lineId, ar }: { id: number | string; lineId: number; ar: boolean }) =>
      $api(`/dispatch-clearings/${id}/lines/${lineId}/tag-ar`, { method: "POST", body: { ar } }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  return {
    ...base,
    fill: fillMutation.mutateAsync,
    surrender: surrenderMutation.mutateAsync,
    isSurrendering: surrenderMutation.isPending,
    unsurrender: unsurrenderMutation.mutateAsync,
    tagAr: tagArMutation.mutateAsync,
    isTaggingAr: tagArMutation.isPending,
    applyCn: applyCnMutation.mutateAsync,
    isApplyingCn: applyCnMutation.isPending,
    unapplyCn: unapplyCnMutation.mutateAsync,
    isUnapplyingCn: unapplyCnMutation.isPending,
  };
}
