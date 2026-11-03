import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import DeviceController from '@/actions/App/Http/Controllers/DeviceController';
import PolicyController from '@/actions/App/Http/Controllers/PolicyController';
import UserController from '@/actions/App/Http/Controllers/UserController';

const chordTimeoutMs = 1000;

const destinations: Record<string, () => string> = {
    d: () => DeviceController.index().url,
    u: () => UserController.index().url,
    p: () => PolicyController.index().url,
};

function isTyping(target: EventTarget | null): boolean {
    return (
        target instanceof HTMLElement &&
        (target.isContentEditable ||
            target.closest('input, textarea, select') !== null)
    );
}

function hasOpenOverlay(): boolean {
    return (
        document.querySelector(
            '[role="dialog"], [role="alertdialog"], [role="menu"], [role="listbox"]',
        ) !== null
    );
}

/**
 * Handle "/" to focus the page's search, and "g" then a letter to navigate.
 */
export function useKeyboardShortcuts(): void {
    useEffect(() => {
        let chordStartedAt: number | null = null;

        const handleKeyDown = (event: KeyboardEvent) => {
            const isPlainKey =
                !event.metaKey &&
                !event.ctrlKey &&
                !event.altKey &&
                !event.repeat;

            if (!isPlainKey || isTyping(event.target) || hasOpenOverlay()) {
                chordStartedAt = null;

                return;
            }

            const isChord =
                chordStartedAt !== null &&
                event.timeStamp - chordStartedAt <= chordTimeoutMs;

            chordStartedAt = null;

            if (isChord) {
                const destination = destinations[event.key];

                if (destination) {
                    event.preventDefault();
                    router.visit(destination());
                }

                return;
            }

            if (event.key === 'g') {
                chordStartedAt = event.timeStamp;

                return;
            }

            if (event.key === '/') {
                const search = document.querySelector<HTMLInputElement>(
                    '[data-shortcut="search"]',
                );

                if (search) {
                    event.preventDefault();
                    search.focus();
                    search.select();
                }
            }
        };

        document.addEventListener('keydown', handleKeyDown);

        return () => document.removeEventListener('keydown', handleKeyDown);
    }, []);
}
