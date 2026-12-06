import { toRef, toValue, computed } from "vue";
import { useQuery } from "@tanstack/vue-query";
import type { MaybeRef, MaybeRefOrGetter } from "vue";
import type { ScanDocument } from "~/components/Scan/types";

interface UseScanDocumentQueryOptions {
  /** Gate the fetch (e.g. only when the module's backend is built). */
  enabled?: MaybeRefOrGetter<boolean>;
  /**
   * Map the raw response into a ScanDocument. Defaults to identity (most
   * endpoints return the shape directly). Modules whose detail response is
   * wrapped (e.g. servicing's `{ order, summary }`) supply a mapper.
   */
  normalize?: (raw: any) => ScanDocument;
}

/**
 * Endpoint-driven fetch of a scannable document. The shared /scan/[type]/[id]
 * page resolves `endpoint` from the registry, so one query serves every
 * transaction type. Query key matches the `[endpoint, id]` convention in
 * useScanMutations / useDocumentMutations so scans invalidate it.
 */
export function useScanDocumentQuery(
  endpoint: MaybeRefOrGetter<string>,
  id: MaybeRef<number | string>,
  options: UseScanDocumentQueryOptions = {},
) {
  const { $api } = useNuxtApp();
  const resolvedId = toRef(id);

  return useQuery<ScanDocument>({
    // Normalized scan data must not replace the raw document detail cache.
    queryKey: computed(() => [toValue(endpoint), String(toValue(resolvedId)), 'scan']),
    queryFn: async () => {
      const raw = await $api<any>(`/${toValue(endpoint)}/${toValue(resolvedId)}`);
      return options.normalize ? options.normalize(raw) : (raw as ScanDocument);
    },
    enabled: computed(
      () =>
        (options.enabled === undefined || toValue(options.enabled)) &&
        !!toValue(endpoint) &&
        !!toValue(resolvedId) &&
        toValue(resolvedId) !== "new",
    ),
  });
}
