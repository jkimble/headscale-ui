<?php

namespace App\Console\Commands;

use App\Enums\DoctorStatus;
use App\Services\Doctor\Doctor;
use App\Services\Doctor\DoctorCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('headscale:doctor {--mail-to= : Also send a test email to this address}')]
#[Description('Check this deployment against everything it needs to work')]
class DoctorCommand extends Command
{
    /**
     * Execute the console command.
     *
     * The report is safe to paste anywhere: it names the API key only by its
     * public prefix, and never reads a mail password.
     */
    public function handle(Doctor $doctor): int
    {
        $checks = $doctor->run();

        $recipient = $this->option('mail-to');

        if (is_string($recipient) && $recipient !== '') {
            $checks[] = $doctor->sendTestEmail($recipient);
        }

        $this->render($checks);

        return $this->countOf($checks, DoctorStatus::Fail) > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Each check gets a whole line, with its status first so the report can be
     * skimmed for the lines that matter. Advice here runs long, and a two
     * column layout would have to squeeze it.
     *
     * @param  list<DoctorCheck>  $checks
     */
    private function render(array $checks): void
    {
        $this->newLine();

        foreach (collect($checks)->groupBy('group') as $group => $grouped) {
            $this->line("<options=bold>{$group}</>");

            foreach ($grouped as $check) {
                $this->line("{$this->badge($check->status)} <options=bold>{$check->label}:</> {$check->message}");
            }

            $this->newLine();
        }

        $this->summarise($checks);
    }

    /**
     * @param  list<DoctorCheck>  $checks
     */
    private function summarise(array $checks): void
    {
        $failed = $this->countOf($checks, DoctorStatus::Fail);
        $warned = $this->countOf($checks, DoctorStatus::Warn);

        if ($failed > 0) {
            $this->components->error("{$failed} problems stop this deployment working. Fix those first.");

            return;
        }

        if ($warned > 0) {
            $this->components->warn("Nothing is broken, but {$warned} things are worth a look.");

            return;
        }

        $this->components->info('Everything checks out.');
    }

    private function badge(DoctorStatus $status): string
    {
        return match ($status) {
            DoctorStatus::Ok => '<fg=green;options=bold>OK</>',
            DoctorStatus::Warn => '<fg=yellow;options=bold>WARN</>',
            DoctorStatus::Fail => '<fg=red;options=bold>FAIL</>',
        };
    }

    /**
     * @param  list<DoctorCheck>  $checks
     */
    private function countOf(array $checks, DoctorStatus $status): int
    {
        return count(array_filter($checks, fn (DoctorCheck $check): bool => $check->status === $status));
    }
}
