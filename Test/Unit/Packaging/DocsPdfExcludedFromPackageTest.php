<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Packaging;

use PHPUnit\Framework\TestCase;

/**
 * Los PDF de docs/pdf se quedan en el repo pero no viajan en el paquete: eran una copia vieja de las guías.
 * Cada vía de empaquetado (zip del Marketplace, composer archive, git archive) debe excluirlos.
 */
final class DocsPdfExcludedFromPackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    public function testMarketplaceZipScriptExcludesDocsPdf(): void
    {
        $script = (string) file_get_contents(self::ROOT . '/bin/package-marketplace.sh');
        self::assertSame(1, preg_match_all('/--exclude\s+"docs\/pdf\/\*"/', $script));
    }

    public function testMarketplaceZipScriptExcludesGitattributes(): void
    {
        $script = (string) file_get_contents(self::ROOT . '/bin/package-marketplace.sh');
        self::assertSame(1, preg_match_all('/--exclude\s+"\.gitattributes"/', $script));
    }

    public function testComposerArchiveExcludesDocsPdf(): void
    {
        $composer = json_decode((string) file_get_contents(self::ROOT . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('/docs/pdf', $composer['archive']['exclude'] ?? []);
    }

    public function testGitArchiveIgnoresDocsPdf(): void
    {
        $attrs = (string) file_get_contents(self::ROOT . '/.gitattributes');
        self::assertSame(1, preg_match_all('/^docs\/pdf\s+export-ignore\s*$/m', $attrs));
    }

    public function testNoGuideLinksToThePdfs(): void
    {
        $linked = [];
        foreach (array_merge(glob(self::ROOT . '/README*.md') ?: [], glob(self::ROOT . '/docs/*.md') ?: [], [self::ROOT . '/CHANGELOG.md']) as $md) {
            if (preg_match('/\]\([^)]*\.pdf\)|href=["\'][^"\']*\.pdf/i', (string) file_get_contents($md)) === 1) {
                $linked[] = basename($md);
            }
        }
        self::assertSame([], $linked);
    }

    /** @return array<string, array{0:string}> */
    public static function maintainerOnly(): array
    {
        return [
            'fixtures guide' => ['docs/test-fixtures.md'],
            'public text check' => ['bin/check-public-text.sh'],
            'public text exceptions' => ['.public-text-allow'],
            'phpunit cache' => ['.phpunit.result.cache'],
        ];
    }

    /** @dataProvider maintainerOnly */
    public function testMaintainerOnlyFilesAreExcludedFromEveryPackagingRoute(string $path): void
    {
        $script = (string) file_get_contents(self::ROOT . '/bin/package-marketplace.sh');
        self::assertSame(1, preg_match_all('/--exclude\s+"' . preg_quote($path, '/') . '"/', $script), 'zip script');
        $composer = json_decode((string) file_get_contents(self::ROOT . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('/' . $path, $composer['archive']['exclude'] ?? [], 'composer archive');
        $attrs = (string) file_get_contents(self::ROOT . '/.gitattributes');
        self::assertSame(1, preg_match_all('/^' . preg_quote($path, '/') . '\s+export-ignore\s*$/m', $attrs), 'git archive');
    }
}
