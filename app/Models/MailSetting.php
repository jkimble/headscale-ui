<?php

namespace App\Models;

use Database\Factories\MailSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The mail server chosen on the settings page, which replaces the MAIL_*
 * environment settings. The table only ever holds one row.
 *
 * @property int $id
 * @property string $host
 * @property int $port
 * @property string|null $username
 * @property string|null $password
 * @property string $from_address
 * @property string $from_name
 * @property string|null $digest_to
 * @property int $digest_days
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['host', 'port', 'username', 'password', 'from_address', 'from_name', 'digest_to', 'digest_days'])]
#[Hidden(['password'])]
class MailSetting extends Model
{
    /** @use HasFactory<MailSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'password' => 'encrypted',
            'digest_days' => 'integer',
        ];
    }
}
