/**
 * Amounts arrive as decimal strings; counting in whole cents keeps sums exact.
 */
export const toCents = (amount: string): number => Math.round(Number(amount) * 100);

export const fromCents = (cents: number): string => (cents / 100).toFixed(2);
