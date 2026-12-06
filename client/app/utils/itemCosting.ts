/**
 * Which item-master figure a supplier-side line starts from.
 *
 * The item master carries each cost twice: a per-case figure (`supplier_cost`,
 * `cost_net`) and a per-piece one (`unit_supplier_cost`, `unit_cost_net`).
 * A line's unit cost / price is the figure for the UOM the operator ENTERED —
 * the case cost on a CS line, the piece cost on a PC line — and the amount is
 * qty × that figure, no conversion. That is how legacy filled the field when
 * an item was picked (the operator could still overwrite it), and how every
 * migrated PO / RR / DM / servicing line foots.
 */

type ItemRow = Record<string, any>;

/** Pieces per entered unit off the item master (PC is always 1). */
export function uomConversion(item: ItemRow | null | undefined, uom: string): number {
  if (!item) return 1;
  if (uom === "CS") return Number(item.case_conversion) || 0;
  if (uom === "WH") return Number(item.whole_conversion) || 0;
  return 1;
}

/**
 * The per-UOM figure from a (case, unit) pair of master columns. A case
 * without its own figure falls back to unit × packing; WH has no column of
 * its own and is always derived.
 */
export function costByUom(item: ItemRow | null | undefined, uom: string, caseKey: string, unitKey: string): number {
  if (!item) return 0;
  const unit = Number(item[unitKey]) || 0;
  if (uom === "CS") {
    const perCase = Number(item[caseKey]) || 0;
    return perCase > 0 ? perCase : round2(unit * (Number(item.case_conversion) || 0));
  }
  if (uom === "WH") return round2(unit * (Number(item.whole_conversion) || 0));
  return unit;
}

/** The supplier's gross cost for the entered unit — what a purchase order books. */
export function supplierCostByUom(item: ItemRow | null | undefined, uom: string): number {
  return costByUom(item, uom, "supplier_cost", "unit_supplier_cost");
}

/** The net cost (after the supplier's own discount/add-on) — what a return to supplier credits. */
export function netCostByUom(item: ItemRow | null | undefined, uom: string): number {
  return costByUom(item, uom, "cost_net", "unit_cost_net");
}

/** The customer price at a level (1–7) for the entered unit: `{piece|case|whole}_price_{level}`. */
export function priceByLevel(item: ItemRow | null | undefined, uom: string, level: number): number {
  if (!item || level < 1 || level > 7) return 0;
  const tier = uom === "CS" ? "case" : uom === "WH" ? "whole" : "piece";
  return Number(item[`${tier}_price_${level}`]) || 0;
}

/**
 * A servicing line's price. Legacy's TDMS015 prompt asked SUPPLIER COST or
 * CUSTOMER PRICE; here price level 0 is the supplier's net cost and 1–7 a
 * customer price level (1,235 of the 1,238 migrated orders are level 0).
 */
export function servicingPrice(item: ItemRow | null | undefined, uom: string, priceLevel: number): number {
  const level = Number(priceLevel) || 0;
  return level >= 1 ? priceByLevel(item, uom, level) : netCostByUom(item, uom);
}

function round2(n: number): number {
  return Math.round(n * 100) / 100;
}
