function containsInOrder(needle: string, haystack: string): boolean {
    let position = 0;

    for (const character of haystack) {
        if (character === needle[position]) {
            position++;
        }

        if (position === needle.length) {
            return true;
        }
    }

    return false;
}

/**
 * Match when every word of the query appears in the text, either whole or as
 * letters in order, so "mcbk alice" finds alice's MacBook.
 */
export function fuzzyMatches(query: string, text: string): boolean {
    const haystack = text.toLowerCase();

    return query
        .toLowerCase()
        .split(/\s+/)
        .filter(Boolean)
        .every(
            (word) =>
                haystack.includes(word) || containsInOrder(word, haystack),
        );
}
