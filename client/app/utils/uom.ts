export const ALL_UOMS = ["PC", "CS", "WH"] as const;

/**
 * UOMs an item can be sold in, mirroring the legacy app's UOM picker.
 *
 * The legacy binary's item-code entry path built the picker like this
 * (recovered from the decompiled `FUN_0041e6d4`): PC — the piece/base unit,
 * conversion 1 — is offered UNCONDITIONALLY, and CS/WH are offered only when
 * that tier's conversion factor (pieces-per-pack) is non-zero; a tier with a
 * zero conversion renders blank and isn't selectable. Barcodes and prices are
 * NOT the gate — legacy data leaves "aspirational" case/whole barcodes (e.g. a
 * whole_barcode of "0") and stale prices on tiers that never got a conversion.
 * Verified against ~2.8M posted lines: every CS/WH line used had a non-zero
 * tier conversion, and CS was posted on conversion=1 items, so the threshold
 * is >0 (not >1).
 */
export function availableUoms(item: Record<string, any> | null | undefined): string[] {
  if (!item) return [...ALL_UOMS];

  const uoms: string[] = ["PC"]; // base unit — always sellable
  if (Number(item.case_conversion) > 0) uoms.push("CS");
  if (Number(item.whole_conversion) > 0) uoms.push("WH");
  return uoms;
}
