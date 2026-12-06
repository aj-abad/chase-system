/**
 * Coerce string values from API responses to numbers for specified keys.
 * Laravel returns decimal columns as strings (e.g. "0.00") which causes
 * Vue prop type warnings on NumberInput components.
 */
export function coerceNumbers(obj: Record<string, any>, keys: string[]): void {
  for (const key of keys) {
    if (key in obj) obj[key] = Number(obj[key]) || 0
  }
}
