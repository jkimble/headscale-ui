export type PolicyDraft = {
    body: string;
    note: string;
    baseUpdatedAt: string | null;
};

const STORAGE_KEY = 'headscale-ui.policy-draft';

/**
 * Keep unsaved work for this tab, because saving can pass through the password
 * confirmation page, which leaves the editor behind.
 */
export function readDraft(): PolicyDraft | null {
    try {
        const stored = sessionStorage.getItem(STORAGE_KEY);

        return stored ? (JSON.parse(stored) as PolicyDraft) : null;
    } catch {
        return null;
    }
}

export function writeDraft(draft: PolicyDraft): void {
    try {
        sessionStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
    } catch {
        // The draft still lives in the page until it is left.
    }
}

export function clearDraft(): void {
    try {
        sessionStorage.removeItem(STORAGE_KEY);
    } catch {
        // Nothing was stored.
    }
}
