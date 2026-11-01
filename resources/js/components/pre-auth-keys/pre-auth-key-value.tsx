import { KeyField } from '@/components/devices/key-field';

/**
 * Headscale keeps only a hash of modern keys, so a masked key has nothing to
 * reveal. Legacy keys are stored in plain text and arrive in full.
 */
export function PreAuthKeyValue({
    preAuthKey,
}: {
    preAuthKey: App.Data.Headscale.PreAuthKeyData;
}) {
    if (preAuthKey.isMasked) {
        return <code className="font-mono text-xs">{preAuthKey.key}</code>;
    }

    return <KeyField value={preAuthKey.key} />;
}
