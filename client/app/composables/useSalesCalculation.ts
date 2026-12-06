/**
 * Client-side mirrors of SalesCalculationService for real-time form computation.
 * Must produce identical results to the PHP backend.
 */

function round2(n: number): number {
  return Math.round(n * 100) / 100
}

/**
 * Apply 5-tier cascading discount.
 * Cascading is NOT additive (10% + 5% ≠ 15%).
 */
export function applyCascadingDiscount(
  amount: number,
  d1: number,
  d2: number,
  d3: number,
  d4: number,
  d5: number,
  additional: number = 0,
): number {
  let net = amount
  for (const disc of [d1, d2, d3, d4, d5]) {
    if (disc > 0) {
      net *= 1 - disc / 100
    }
  }
  net -= additional
  return round2(net)
}

/**
 * Calculate VAT component from a VAT-inclusive amount.
 * Philippine standard: 12%.
 */
export function calculateVatInclusive(amount: number): number {
  return round2(amount - amount / 1.12)
}

/**
 * Calculate a single line item total.
 */
export function calculateLineTotal(
  qty: number,
  price: number,
  d1: number = 0,
  d2: number = 0,
  d3: number = 0,
  d4: number = 0,
  d5: number = 0,
  additional: number = 0,
) {
  const amount = round2(qty * price)
  const gross = applyCascadingDiscount(amount, d1, d2, d3, d4, d5, additional)
  const discAmount = round2(amount - gross)
  const vat = calculateVatInclusive(gross)

  return { amount, gross, discAmount, vat }
}

/**
 * Calculate header-level totals from line items.
 */
export function calculateHeaderTotals(
  lines: Array<{ amount: number; gross: number }>,
  pdisc1: number = 0,
  pdisc2: number = 0,
  pdisc3: number = 0,
  pdisc4: number = 0,
  pdisc5: number = 0,
  additionalDisc: number = 0,
) {
  let grossAmount = 0
  let itemAmount = 0

  for (const line of lines) {
    grossAmount += line.amount
    itemAmount += line.gross
  }

  grossAmount = round2(grossAmount)
  itemAmount = round2(itemAmount)

  const finalAmount = applyCascadingDiscount(
    itemAmount, pdisc1, pdisc2, pdisc3, pdisc4, pdisc5, additionalDisc,
  )

  const discountAmount = round2(itemAmount - finalAmount)
  const vat = calculateVatInclusive(finalAmount)

  return { grossAmount, itemAmount, discountAmount, finalAmount, vat }
}
