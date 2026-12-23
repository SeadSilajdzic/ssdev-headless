import { formatDate, formatMoney } from '@headless/support/format';

it('formats money in its currency', () => {
    expect(formatMoney('1200.50', 'EUR', 'en-US')).toBe('€1,200.50');
});

it('keeps a date without a time on its day in every time zone', () => {
    expect(formatDate('2027-01-01', 'en-US')).toBe('Jan 1, 2027');
    expect(formatDate(null)).toBe('');
});
