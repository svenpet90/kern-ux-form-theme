<?php

declare(strict_types=1);

namespace Inixmedia\KernUxFormTheme\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Source;

/**
 * Compiles every template in templates/ with the form extensions loaded,
 * so syntax errors, unknown blocks, filters, functions and tests fail CI —
 * the equivalent of "bin/console lint:twig" without a Symfony kernel.
 */
final class TwigLintTest extends KernLayoutTestCase
{
    #[DataProvider('provideTemplates')]
    public function testTemplateCompiles(string $file): void
    {
        $source = new Source((string) file_get_contents($file), basename($file), $file);

        $this->twig->parse($this->twig->tokenize($source));

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTemplates(): iterable
    {
        $files = glob(self::templateDir().'/*.twig') ?: [];
        self::assertNotEmpty($files, 'No templates found in '.self::templateDir());

        foreach ($files as $file) {
            yield basename($file) => [$file];
        }
    }

    public function testThemeOnlyReferencesBlocksKnownToTheBaseLayout(): void
    {
        // Every block the theme overrides or calls via block()/parent() must
        // exist somewhere in the theme itself or in form_div_layout.html.twig,
        // otherwise rendering silently falls back to default markup.
        $theme = (string) file_get_contents(self::templateDir().'/kern_layout.html.twig');
        $base = (string) file_get_contents(self::twigBridgeViewsDir().'/Form/form_div_layout.html.twig');

        preg_match_all('/\{%-?\s*block\s+(\w+)/', $theme.$base, $defined);
        preg_match_all('/block\(\'(\w+)\'\)/', $theme, $called);

        $unknown = array_diff(array_unique($called[1]), array_unique($defined[1]));

        self::assertSame([], array_values($unknown), 'Theme calls blocks that are defined nowhere.');
    }
}
