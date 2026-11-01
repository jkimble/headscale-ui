<?php

namespace App\Services\Headscale;

use App\Data\PolicyVersionData;
use App\Models\PolicyVersion;

/**
 * Keeps earlier policies in this app's own database, because headscale keeps
 * only the current one. A wiped headscale database leaves this history intact.
 */
class PolicyHistory
{
    private const int SHOWN_VERSIONS = 50;

    /**
     * @return list<PolicyVersionData>
     */
    public function recent(): array
    {
        return array_values(PolicyVersion::query()
            ->latest('id')
            ->limit(self::SHOWN_VERSIONS)
            ->get()
            ->map(fn (PolicyVersion $version): PolicyVersionData => PolicyVersionData::fromModel($version))
            ->all());
    }

    /**
     * Keep the server's current policy before it is replaced, if it was set
     * outside this app and so isn't in the history yet.
     */
    public function preserve(string $serverBody): void
    {
        if (trim($serverBody) === '' || PolicyVersion::query()->latest('id')->value('body') === $serverBody) {
            return;
        }

        PolicyVersion::query()->create([
            'body' => $serverBody,
            'note' => 'Copied from headscale before it was replaced',
        ]);
    }

    public function record(string $body, string $author, ?string $note): void
    {
        PolicyVersion::query()->create(['body' => $body, 'author' => $author, 'note' => $note]);
    }
}
