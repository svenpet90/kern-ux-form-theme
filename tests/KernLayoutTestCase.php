<?php

declare(strict_types=1);

namespace Inixmedia\KernUxFormTheme\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\AppVariable;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Bridge\Twig\Form\TwigRendererEngine;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

/**
 * Boots a standalone Twig environment (no Symfony kernel) with the KERN UX
 * form theme, mirroring how Symfony's own AbstractBootstrap5LayoutTestCase
 * exercises the bootstrap themes.
 */
abstract class KernLayoutTestCase extends TestCase
{
    protected FormFactoryInterface $formFactory;
    protected Environment $twig;

    protected function setUp(): void
    {
        $this->formFactory = Forms::createFormFactory();
        $this->bootTwig();
    }

    /**
     * Rebuilds the Twig environment. Call it from a test before rendering to
     * exercise the theme with a translator, or with the Twig globals it reads.
     *
     * @param array<string, mixed> $globals
     */
    protected function bootTwig(?TranslatorInterface $translator = null, array $globals = []): void
    {
        $loader = new FilesystemLoader([self::templateDir()]);
        // Makes {% use "form_div_layout.html.twig" %} resolvable.
        $loader->addPath(self::twigBridgeViewsDir().'/Form');

        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension($translator));
        $twig->addExtension(new FormExtension());

        foreach ($globals as $name => $value) {
            $twig->addGlobal($name, $value);
        }

        $rendererEngine = new TwigRendererEngine(['kern_layout.html.twig'], $twig);
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            FormRenderer::class => static fn (): FormRenderer => new FormRenderer($rendererEngine),
        ]));

        $this->twig = $twig;
    }

    protected static function templateDir(): string
    {
        return \dirname(__DIR__).'/templates';
    }

    protected static function twigBridgeViewsDir(): string
    {
        return \dirname((new \ReflectionClass(AppVariable::class))->getFileName()).'/Resources/views';
    }

    protected function renderRow(FormView $view): string
    {
        return $this->renderer()->searchAndRenderBlock($view, 'row');
    }

    protected function renderWidget(FormView $view): string
    {
        return $this->renderer()->searchAndRenderBlock($view, 'widget');
    }

    protected function renderLabel(FormView $view): string
    {
        return $this->renderer()->searchAndRenderBlock($view, 'label');
    }

    protected function renderErrors(FormView $view): string
    {
        return $this->renderer()->searchAndRenderBlock($view, 'errors');
    }

    private function renderer(): FormRenderer
    {
        return $this->twig->getRuntime(FormRenderer::class);
    }
}
