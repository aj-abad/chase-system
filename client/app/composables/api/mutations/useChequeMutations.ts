import { useMutation, useQueryClient } from "@tanstack/vue-query";
import type { ChequePayload } from "../types/cheque";

/**
 * Cheque mutations = the canonical document set (create/update/post/cancel/
 * unpost) plus the clearing-lifecycle verbs unique to the register:
 * deposit -> clear -> bounce, and replace (records a fresh cheque for a bounced
 * one). Each goes through useMutation so the global MutationCache error toast
 * surfaces the server's 422 (e.g. "postdated cheque has not matured yet").
 */
export function useChequeMutations() {
  const base = useDocumentMutations<ChequePayload>({ endpoint: "cheques" });
  const { $api } = useNuxtApp();
  const queryClient = useQueryClient();

  const invalidate = (id: number | string) => {
    queryClient.invalidateQueries({ queryKey: ["crud", "cheques"] });
    queryClient.invalidateQueries({ queryKey: ["cheques", String(id)] });
  };

  const depositMutation = useMutation({
    mutationFn: ({ id, depository_account, deposited_date }: { id: number | string; depository_account: string; deposited_date?: string | null }) =>
      $api(`/cheques/${id}/deposit`, { method: "POST", body: { depository_account, deposited_date } }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  const clearMutation = useMutation({
    mutationFn: ({ id, cleared_date }: { id: number | string; cleared_date?: string | null }) =>
      $api(`/cheques/${id}/clear`, { method: "POST", body: { cleared_date } }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  const bounceMutation = useMutation({
    mutationFn: ({ id, bounce_reason, bounced_date }: { id: number | string; bounce_reason: string; bounced_date?: string | null }) =>
      $api(`/cheques/${id}/bounce`, { method: "POST", body: { bounce_reason, bounced_date } }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  const replaceMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: ChequePayload }) =>
      $api(`/cheques/${id}/replace`, { method: "POST", body: payload as Record<string, any> }),
    onSuccess: (_, { id }) => invalidate(id),
  });

  return {
    ...base,
    deposit: depositMutation.mutateAsync,
    isDepositing: depositMutation.isPending,
    clear: clearMutation.mutateAsync,
    isClearing: clearMutation.isPending,
    bounce: bounceMutation.mutateAsync,
    isBouncing: bounceMutation.isPending,
    replace: replaceMutation.mutateAsync,
    isReplacing: replaceMutation.isPending,
  };
}
