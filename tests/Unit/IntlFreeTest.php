<?php

use Illuminate\Support\Number;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/*
 * The Docker image has no intl extension, but local PHP usually does, so code
 * that needs it passes here and crashes in production.
 */

arch('app code avoids the Number helper, which needs intl')
    ->expect('App')
    ->not->toUse(Number::class);

test('app code avoids Str::plural prependCount, which needs intl', function () {
    $offenders = collect(Finder::create()->files()->in(dirname(__DIR__, 2).'/app')->name('*.php'))
        ->filter(fn (SplFileInfo $file): bool => str_contains($file->getContents(), 'prependCount'))
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
