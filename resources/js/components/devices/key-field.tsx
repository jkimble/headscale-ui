import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import { CopyValue } from '@/components/copy-value';
import { Button } from '@/components/ui/button';

export function KeyField({ value }: { value: string }) {
    const [revealed, setRevealed] = useState(false);

    if (!value) {
        return <span className="text-muted-foreground">None</span>;
    }

    const shown = revealed ? value : `${value.slice(0, 16)}…`;

    return (
        <span className="inline-flex max-w-full items-center gap-1">
            <CopyValue
                value={value}
                label={shown}
                className="text-left break-all"
            />
            <Button
                variant="ghost"
                size="icon"
                className="size-6 shrink-0"
                aria-label={revealed ? 'Hide key' : 'Reveal key'}
                onClick={() => setRevealed(!revealed)}
            >
                {revealed ? (
                    <EyeOff className="size-3" />
                ) : (
                    <Eye className="size-3" />
                )}
            </Button>
        </span>
    );
}
