import { calculateLineTotal } from "~/composables/useSalesCalculation";

export function useCustomerLineItemPrices(customerId: Ref<any>) {
  const { $api, $toast } = useNuxtApp();

  function recalcLine(line: Record<string, any>) {
    const calc = calculateLineTotal(
      Number(line.qty) || 0,
      Number(line.price) || 0,
      Number(line.discount_1) || 0,
      Number(line.discount_2) || 0,
      Number(line.discount_3) || 0,
      Number(line.discount_4) || 0,
      Number(line.discount_5) || 0,
      Number(line.discount_additional) || 0,
    );
    line.amount = calc.amount;
    line.gross = calc.gross;
    line.vat = calc.vat;
  }

  const priceRequests = new WeakMap<object, symbol>();

  async function fetchPrice(line: Record<string, any>) {
    const request = Symbol();
    priceRequests.set(line, request);
    const requestedCustomer = customerId.value;
    if (!customerId.value || !line.item_id) {
      recalcLine(line);
      return;
    }
    try {
      const priceData = await $api<any>(
        `/items/${line.item_id}/price?customer_id=${customerId.value}&uom=${line.uom}`,
      );
      if (priceRequests.get(line) !== request || customerId.value !== requestedCustomer) return;
      line.price = priceData.unit_price ?? 0;
      line.discount_1 = priceData.discounts?.discount_1 ?? 0;
      line.discount_2 = priceData.discounts?.discount_2 ?? 0;
      line.discount_3 = priceData.discounts?.discount_3 ?? 0;
      line.discount_4 = priceData.discounts?.discount_4 ?? 0;
      line.discount_5 = priceData.discounts?.discount_5 ?? 0;
      line.discount_additional = priceData.discounts?.discount_amount ?? 0;
      // Default the charge-to from the customer/supplier discount agreement;
      // the operator can still override it per line.
      line.discount_charge = priceData.discounts?.charge_to ?? null;
    } catch {
      const name = line.item_description || line.item_code || "item";
      $toast.error(`Failed to fetch price for ${name}`);
    }
    recalcLine(line);
  }

  async function refetchAllPrices(lines: Record<string, any>[]) {
    if (!customerId.value || lines.length === 0) return null;
    await Promise.all(lines.filter((l) => l.item_id).map((l) => fetchPrice(l)));
    return lines;
  }

  return { fetchPrice, refetchAllPrices, recalcLine };
}
