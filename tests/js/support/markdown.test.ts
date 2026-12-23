import { insertImage, prefixLines, wrapSelection } from '@headless/support/markdown';

it('wraps the selection and keeps it selected', () => {
    expect(wrapSelection({ text: 'a big day', start: 2, end: 5 }, '**', '**')).toEqual({ text: 'a **big** day', start: 4, end: 7 });
    expect(wrapSelection({ text: '', start: 0, end: 0 }, '**', '**')).toEqual({ text: '****', start: 2, end: 2 });
});

it('marks every selected line from its start', () => {
    expect(prefixLines({ text: 'one\ntwo\nthree', start: 5, end: 10 }, '- ')).toEqual({ text: 'one\n- two\n- three', start: 7, end: 14 });
    expect(prefixLines({ text: 'one', start: 0, end: 0 }, '## ')).toEqual({ text: '## one', start: 3, end: 3 });
});

it('puts an image after the selection', () => {
    expect(insertImage({ text: 'ab', start: 0, end: 1 }, 7)).toEqual({ text: 'a![](media:7)b', start: 13, end: 13 });
});
