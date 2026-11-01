<?php

namespace App\Data;

use App\Models\PolicyVersion;
use Spatie\LaravelData\Data;

class PolicyVersionData extends Data
{
    public function __construct(
        public int $id,
        public string $body,
        public ?string $author,
        public ?string $note,
        public string $createdAt,
    ) {}

    public static function fromModel(PolicyVersion $version): self
    {
        return new self(
            $version->id,
            $version->body,
            $version->author,
            $version->note,
            $version->created_at->toIso8601String(),
        );
    }
}
