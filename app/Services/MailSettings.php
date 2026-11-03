<?php

namespace App\Services;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Mail;

/**
 * Decides how this app sends mail. Settings saved on the settings page win,
 * and the MAIL_* environment settings apply until something is saved.
 *
 * Saved settings are applied just before sending, rather than at boot, because
 * every container reads them from the database and Octane workers live on.
 */
class MailSettings
{
    private const int SMTP_TIMEOUT_SECONDS = 15;

    public function saved(): ?MailSetting
    {
        return MailSetting::query()->first();
    }

    /**
     * Point the mailer at the saved server, if there is one.
     */
    public function apply(): void
    {
        $saved = $this->saved();

        if ($saved === null) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $saved->host,
            'mail.mailers.smtp.port' => $saved->port,
            'mail.mailers.smtp.username' => $saved->username,
            'mail.mailers.smtp.password' => $saved->password,
            'mail.mailers.smtp.timeout' => self::SMTP_TIMEOUT_SECONDS,
            'mail.from.address' => $saved->from_address,
            'mail.from.name' => $saved->from_name,
        ]);

        Mail::purge('smtp');
    }

    public function digestRecipient(): ?string
    {
        $saved = $this->saved();

        return $saved === null ? config('headscale.digest.to') : $saved->digest_to;
    }

    public function digestDays(): int
    {
        return $this->saved()->digest_days ?? (int) config('headscale.digest.days');
    }
}
