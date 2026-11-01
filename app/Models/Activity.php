<?php

namespace App\Models;

use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $actor
 * @property ActivityAction $action
 * @property string $target_type
 * @property string|null $target_id
 * @property string|null $summary
 * @property ActivityResult $result
 * @property string|null $message
 * @property Carbon $created_at
 */
#[Fillable(['actor', 'action', 'target_type', 'target_id', 'summary', 'result', 'message'])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    protected $table = 'activity_log';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'result' => ActivityResult::class,
        ];
    }
}
