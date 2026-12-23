import { addDays, wallClock } from '@headless/support/dates';

it('adds days across months and clock changes', () => {
    expect(addDays('2027-02-27', 2)).toBe('2027-03-01');
    expect(addDays('2027-03-29', -2)).toBe('2027-03-27');
});

it('reads the wall clock the server sent', () => expect(wallClock('2027-03-28T09:30:00+02:00')).toEqual({ date: '2027-03-28', time: '09:30' }));
