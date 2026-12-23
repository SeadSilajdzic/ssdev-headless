const MS_PER_DAY = 86_400_000;

/**
 * Works on calendar dates (YYYY-MM-DD) in UTC, where every day has 24 hours.
 */
export function addDays(date: string, days: number): string {
    return new Date(Date.parse(date) + days * MS_PER_DAY).toISOString().slice(0, 10);
}

/**
 * The server sends times with the offset of the booking timezone, so the text itself is its wall clock.
 */
export function wallClock(value: string): { date: string; time: string } {
    return { date: value.slice(0, 10), time: value.slice(11, 16) };
}
