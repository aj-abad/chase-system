import { toRef, toValue, computed } from "vue";
import { useQuery } from "@tanstack/vue-query";
import type { MaybeRef } from "vue";
import type { Cheque } from "../types/cheque";

export function useChequeQuery(id: MaybeRef<number | string>) {
  const { $api } = useNuxtApp();
  const resolvedId = toRef(id);
  return useQuery<Cheque>({
    queryKey: ["cheques", resolvedId],
    queryFn: () => $api<Cheque>(`/cheques/${toValue(resolvedId)}`),
    enabled: computed(() => !!toValue(resolvedId) && toValue(resolvedId) !== "new"),
  });
}
