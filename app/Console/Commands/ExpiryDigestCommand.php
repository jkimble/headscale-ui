<?php

namespace App\Console\Commands;

use App\Data\Headscale\AttentionItemData;
use App\Exceptions\HeadscaleException;
use App\Mail\ExpiryDigest;
use App\Services\Headscale\TailnetOverview;
use App\Services\MailSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('headscale:expiry-digest {--days= : Days to look ahead, instead of HEADSCALE_DIGEST_DAYS}')]
#[Description('Email a digest of the devices and keys that expire soon')]
class ExpiryDigestCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(TailnetOverview $overview, MailSettings $mailSettings): int
    {
        $recipient = $mailSettings->digestRecipient();

        if (! is_string($recipient) || $recipient === '') {
            $this->components->warn('No digest recipient is set, so no digest was sent.');

            return self::SUCCESS;
        }

        $days = (int) ($this->option('days') ?? $mailSettings->digestDays());

        try {
            $items = array_values(array_filter(
                $overview->load($days)->attention,
                fn (AttentionItemData $item): bool => $item->kind->isExpiry(),
            ));
        } catch (HeadscaleException $exception) {
            $this->components->error($exception->userMessage());

            return self::FAILURE;
        }

        if ($items === []) {
            $this->components->info("Nothing expires in the next {$days} days.");

            return self::SUCCESS;
        }

        $mailSettings->apply();

        Mail::to($recipient)->send(new ExpiryDigest($items, $days));

        $this->components->info('Digest sent with '.count($items).' items.');

        return self::SUCCESS;
    }
}
