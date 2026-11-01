<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

#[Signature('headscale-ui:backup {--keep=8 : How many backups to keep}')]
#[Description('Copy the SQLite database into storage/backups, removing the oldest copies')]
class BackupDatabaseCommand extends Command
{
    /**
     * Execute the console command.
     *
     * VACUUM INTO writes a consistent copy even while the app is using the
     * database, which copying the file would not.
     */
    public function handle(): int
    {
        $directory = storage_path('backups');

        File::ensureDirectoryExists($directory);

        $path = $directory.'/database-'.now()->format('Y-m-d-His').'.sqlite';

        DB::statement('VACUUM INTO ?', [$path]);

        $backups = collect(File::glob($directory.'/database-*.sqlite'))->sort()->values();
        $keep = max(1, (int) $this->option('keep'));

        $backups->slice(0, max(0, $backups->count() - $keep))->each(fn (string $old): bool => File::delete($old));

        $this->components->info("Backup written to {$path}");

        return self::SUCCESS;
    }
}
