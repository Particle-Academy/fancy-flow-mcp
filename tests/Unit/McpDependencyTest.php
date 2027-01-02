<?php

declare(strict_types=1);

use Composer\Semver\Semver;

it('keeps the Laravel 11 MCP line and admits only patched 1.x releases without raising the PHP floor', function (string $version, bool $allowed): void {
    $manifest = json_decode(file_get_contents(__DIR__.'/../../composer.json'), true, flags: JSON_THROW_ON_ERROR);

    expect(Semver::satisfies($version, $manifest['require']['laravel/mcp']))->toBe($allowed)
        ->and(Semver::satisfies('8.3.0', $manifest['require']['php']))->toBeTrue()
        ->and($manifest['require']['particle-academy/fancy-flow-php'])->toBe('>=0.8 <2.0');
})->with([
    'Laravel 11 line' => ['0.9.0', true],
    'Laravel 11 patch' => ['0.9.7', true],
    'older 1.0' => ['1.0.0', false],
    'older 1.1' => ['1.1.9', false],
    'last affected' => ['1.2.0', false],
    'first fixed' => ['1.2.1', true],
    'compatible later minor' => ['1.3.0', true],
    'future major' => ['2.0.0', false],
]);
