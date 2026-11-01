<?php

namespace App\Models;

use Database\Factories\PolicyVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $body
 * @property string|null $author
 * @property string|null $note
 * @property Carbon $created_at
 */
#[Fillable(['body', 'author', 'note'])]
class PolicyVersion extends Model
{
    /** @use HasFactory<PolicyVersionFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;
}
