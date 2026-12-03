<?php

declare(strict_types=1);

namespace Inixmedia\KernUxFormTheme\Tests;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Minimal translator over an in-memory catalogue.
 *
 * symfony/translation is not a dependency of this bundle — only the contracts
 * are — so the tests bring their own implementation instead of pulling the full
 * component in just to assert that the theme asks the translator at all.
 */
final class CatalogueTranslator implements TranslatorInterface
{
    /**
     * @param array<string, array<string, string>> $catalogue domain => [id => translation]
     */
    public function __construct(
        private readonly array $catalogue,
        private readonly string $locale = 'en',
    ) {
    }

    public function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        $translated = $this->catalogue[$domain ?? 'messages'][$id] ?? $id;

        return strtr($translated, $parameters);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }
}
