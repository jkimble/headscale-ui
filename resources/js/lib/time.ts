const units: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31_536_000],
    ['month', 2_592_000],
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
];

const relativeFormatter = new Intl.RelativeTimeFormat('en', {
    numeric: 'auto',
});

const absoluteFormatter = new Intl.DateTimeFormat('en', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

export function formatRelative(timestamp: string, now: number): string {
    const seconds = Math.round((new Date(timestamp).getTime() - now) / 1000);

    for (const [unit, unitSeconds] of units) {
        if (Math.abs(seconds) >= unitSeconds) {
            return relativeFormatter.format(
                Math.trunc(seconds / unitSeconds),
                unit,
            );
        }
    }

    return 'just now';
}

export function formatAbsolute(timestamp: string): string {
    return absoluteFormatter.format(new Date(timestamp));
}
