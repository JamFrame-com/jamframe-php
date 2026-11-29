<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Client;

final class VersionTest extends \PHPUnit\Framework\TestCase
{
    public function testTheChangelogHasThisVersion(): void
    {
        $changelog = (string) file_get_contents(dirname(__DIR__) . '/CHANGELOG.md');
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', Client::VERSION);
        self::assertStringContainsString("\n## " . Client::VERSION . "\n", $changelog);
    }

    public function testComposerJsonHasNoVersion(): void
    {
        // Packagist takes versions from git tags; a "version" field would fight them.
        $composer = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
        self::assertIsArray($composer);
        self::assertArrayNotHasKey('version', $composer);
        self::assertSame('jamframe/jamframe', $composer['name']);
    }
}
