export interface TextSelection {
    text: string;
    start: number;
    end: number;
}

/**
 * Puts marks around the selected text and keeps that text selected.
 */
export function wrapSelection({ text, start, end }: TextSelection, before: string, after: string): TextSelection {
    return {
        text: text.slice(0, start) + before + text.slice(start, end) + after + text.slice(end),
        start: start + before.length,
        end: end + before.length,
    };
}

/**
 * Puts a mark at the start of every selected line.
 */
export function prefixLines({ text, start, end }: TextSelection, prefix: string): TextSelection {
    const from = text.lastIndexOf('\n', start - 1) + 1;
    const lines = text.slice(from, end).split('\n');
    const marked = lines.map((line) => prefix + line).join('\n');

    return {
        text: text.slice(0, from) + marked + text.slice(end),
        start: start + prefix.length,
        end: end + prefix.length * lines.length,
    };
}

/**
 * The server replaces media:ID with the address of the image and adds its description.
 */
export function insertImage({ text, end }: TextSelection, mediaId: number): TextSelection {
    const image = `![](media:${mediaId})`;
    const position = end + image.length;

    return { text: text.slice(0, end) + image + text.slice(end), start: position, end: position };
}
