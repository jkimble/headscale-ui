import { Check, Copy } from 'lucide-react';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';

type Props = {
    value: string;
    label?: string;
    className?: string;
};

export function CopyValue({ value, label, className }: Props) {
    const [copiedText, copy] = useClipboard();
    const Icon = copiedText === value ? Check : Copy;

    return (
        <button
            type="button"
            onClick={() => void copy(value)}
            aria-label={`Copy ${value}`}
            className={cn(
                'group inline-flex items-center gap-1.5 font-mono text-xs hover:text-foreground',
                className,
            )}
        >
            {label ?? value}
            <Icon className="size-3 opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100" />
        </button>
    );
}
