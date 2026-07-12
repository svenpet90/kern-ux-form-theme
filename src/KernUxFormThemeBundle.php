<?php

declare(strict_types=1);

namespace Inixmedia\KernUxFormTheme;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Registers the bundle so the form theme is available as
 * "@KernUxFormTheme/kern_layout.html.twig".
 */
final class KernUxFormThemeBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
