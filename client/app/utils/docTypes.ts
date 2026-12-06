/**
 * Display label for a return/doc type value. The stored enum value stays
 * "B.O." (backend `in:B.O.,GOOD,LOOSE`); only the UI reads it as "Bad Order".
 */
export const returnTypeLabel = (value?: string | null): string =>
  value === "B.O." ? "Bad Order" : (value ?? "");

export const isSalesInvoice = (
  f: Partial<OrderSlip> | Partial<SalesInvoice>,
): f is Partial<SalesInvoice> => "si_number" in f;

// A loaded sales invoice carries ref_date too, so exclude it explicitly —
// si_number is the reliable discriminator (order slips no longer have it).
export const isOrderSlip = (
  f: Partial<OrderSlip> | Partial<SalesInvoice>,
): f is Partial<OrderSlip> => "ref_date" in f && !("si_number" in f);
