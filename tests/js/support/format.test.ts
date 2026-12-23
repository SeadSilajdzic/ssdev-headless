import { formatDate, formatMoney, formattingLocale } from '@headless/support/format';

it('formats money in its currency', () => {
    expect(formatMoney('1200.50', 'EUR', 'en-US')).toBe('€1,200.50');
});

it('keeps a date without a time on its day in every time zone', () => {
    expect(formatDate('2027-01-01', 'en-US')).toBe('Jan 1, 2027');
    expect(formatDate(null, 'en-US')).toBe('');
});

it('writes numbers when the browser has no month names for the language', () => {
    const format = vi.spyOn(Date.prototype, 'toLocaleDateString').mockImplementation((_, options) => (options?.month === 'short' ? '2027 M03 1' : '2027-03-01'));

    expect(formatDate('2027-03-01', 'bs')).toBe('2027-03-01');
    format.mockRestore();
});

it('follows the language of the application in the region of the browser', () => {
    expect(formattingLocale('en', ['bs', 'en-GB', 'en-US'])).toBe('en-GB');
    expect(formattingLocale('en', ['bs'])).toBe('en');
    expect(formattingLocale('pt_BR', ['pt-PT'])).toBe('pt-BR');
});
