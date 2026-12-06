interface ItemStockResponse {
  item_id: number;
  item_code: string;
  stock_stockroom: number;
  stock_selling_area: number;
  stock_bin: number;
  stock_bad_order: number;
  case_conversion: number;
  whole_conversion: number;
}

/**
 * Advisory on-hand check for document line entry. Shows a warning toast when
 * a line's requested quantity (converted to pieces) exceeds the item's stock
 * at the document's location. Never blocks entry — availability here is
 * informational during booking; hard guards belong to posting.
 */
export function useStockWarning(location: MaybeRefOrGetter<string | null | undefined>) {
  const { $api, $toast } = useNuxtApp();

  const warnIfInsufficientStock = useDebounceFn(async (line: Record<string, any>) => {
    const qty = Number(line.qty) || 0;
    if (!line.item_id || qty <= 0) return;

    try {
      const stock = await $api<ItemStockResponse>(`/items/${line.item_id}/stock`);

      const conversion =
        line.uom === "CS"
          ? stock.case_conversion
          : line.uom === "WH"
            ? stock.whole_conversion
            : 1;
      const requested = qty * (conversion || 1);

      const loc = toValue(location) === "SELLING AREA" ? "SELLING AREA" : "STOCKROOM";
      const onHand = loc === "SELLING AREA" ? stock.stock_selling_area : stock.stock_stockroom;

      if (requested > onHand) {
        const name = line.item_description || line.item_code || "item";
        $toast.warning(
          `Not enough stock for ${name}: needs ${trim(requested)} pc, on hand ${trim(onHand)} pc in ${loc}`,
        );
      }
    } catch {
      // Advisory only — a failed stock lookup must not interrupt line entry.
    }
  }, 400);

  return { warnIfInsufficientStock };
}

function trim(n: number): number {
  return Number(n.toFixed(2));
}
