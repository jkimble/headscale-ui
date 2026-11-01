export const keyExpiryOptions: {
    value: App.Enums.KeyExpiryPreset;
    label: string;
}[] = [
    { value: '1h', label: '1 hour' },
    { value: '1d', label: '1 day' },
    { value: '7d', label: '7 days' },
    { value: '30d', label: '30 days' },
    { value: '90d', label: '90 days' },
    { value: 'custom', label: 'Custom date' },
    { value: 'never', label: 'Never (100 years)' },
];
