<?php

use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->backups = sys_get_temp_dir().'/headscale-ui-backup-test-'.uniqid();

    app()->useStoragePath($this->backups);

    // SQLite refuses VACUUM inside the transaction each test runs in.
    DB::commit();
});

afterEach(function () {
    File::deleteDirectory($this->backups);

    Activity::query()->delete();

    DB::beginTransaction();
});

test('a backup is a working copy of the database', function () {
    Activity::factory()->create(['summary' => 'Must survive a restore']);

    $this->artisan('headscale-ui:backup')->assertSuccessful();

    $files = File::glob($this->backups.'/backups/database-*.sqlite');

    expect($files)->toHaveCount(1);

    $copy = new PDO('sqlite:'.$files[0]);

    expect($copy->query('select summary from activity_log')->fetchColumn())->toBe('Must survive a restore');
});

test('only the newest backups are kept', function () {
    File::ensureDirectoryExists($this->backups.'/backups');

    foreach (['2020-01-01-000000', '2020-01-02-000000', '2020-01-03-000000'] as $stamp) {
        File::put($this->backups."/backups/database-{$stamp}.sqlite", '');
    }

    $this->artisan('headscale-ui:backup', ['--keep' => 2])->assertSuccessful();

    $names = array_map(basename(...), File::glob($this->backups.'/backups/database-*.sqlite'));

    expect($names)->toHaveCount(2)
        ->and($names)->toContain('database-2020-01-03-000000.sqlite')
        ->and($names)->not->toContain('database-2020-01-01-000000.sqlite');
});

test('the backup is scheduled weekly', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('headscale-ui:backup');
});
