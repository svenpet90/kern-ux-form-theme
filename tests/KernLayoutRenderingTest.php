<?php

declare(strict_types=1);

namespace Inixmedia\KernUxFormTheme\Tests;

use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;

/**
 * Renders real Symfony forms through the theme and asserts the KERN UX
 * markup (https://www.kern-ux.de/komponenten/) is produced.
 */
final class KernLayoutRenderingTest extends KernLayoutTestCase
{
    public function testTextRowRendersKernFormInput(): void
    {
        $form = $this->formFactory->createNamed('name', TextType::class, null, [
            'label' => 'Vorname',
            'help' => 'Wie im Ausweis angegeben',
        ]);

        $html = $this->renderRow($form->createView());

        self::assertStringContainsString('class="kern-form-input"', $html);
        self::assertStringContainsString('kern-form-input__input', $html);
        self::assertStringContainsString('class="kern-label"', $html);
        self::assertStringContainsString('Vorname', $html);
        self::assertStringContainsString('kern-hint', $html);
        self::assertStringContainsString('id="name_help"', $html);
    }

    public function testRequiredFieldUsesAriaRequiredInsteadOfRequiredAttribute(): void
    {
        $form = $this->formFactory->createNamed('name', TextType::class, null, ['required' => true]);

        $html = $this->renderWidget($form->createView());

        self::assertStringContainsString('aria-required="true"', $html);
        self::assertStringNotContainsString('required="required"', $html);
    }

    public function testOptionalFieldIsMarkedOptionalPerKernGuidelines(): void
    {
        $form = $this->formFactory->createNamed('name', TextType::class, null, ['required' => false]);

        $html = $this->renderLabel($form->createView());

        self::assertStringContainsString('kern-label__optional', $html);
    }

    public function testRequiredFieldLabelHasNoOptionalMarker(): void
    {
        $form = $this->formFactory->createNamed('name', TextType::class, null, ['required' => true]);

        self::assertStringNotContainsString('kern-label__optional', $this->renderLabel($form->createView()));
    }

    public function testTextareaWidget(): void
    {
        $form = $this->formFactory->createNamed('message', TextareaType::class);

        self::assertStringContainsString('kern-form-input__input', $this->renderWidget($form->createView()));
    }

    public function testCollapsedChoiceRendersSelectWithWrapper(): void
    {
        $form = $this->formFactory->createNamed('salutation', ChoiceType::class, null, [
            'choices' => ['Frau' => 'f', 'Herr' => 'm'],
        ]);

        $html = $this->renderWidget($form->createView());

        self::assertStringContainsString('kern-form-input__select-wrapper', $html);
        self::assertStringContainsString('kern-form-input__select', $html);
        self::assertStringContainsString('<select', $html);
    }

    public function testExpandedChoiceRendersKernFieldsetWithRadios(): void
    {
        $form = $this->formFactory->createNamed('salutation', ChoiceType::class, null, [
            'choices' => ['Frau' => 'f', 'Herr' => 'm'],
            'expanded' => true,
            'multiple' => false,
            'label' => 'Anrede',
        ]);

        $html = $this->renderRow($form->createView());

        self::assertStringContainsString('<fieldset', $html);
        self::assertStringContainsString('kern-fieldset', $html);
        self::assertStringContainsString('<legend', $html);
        self::assertStringContainsString('kern-fieldset__body', $html);
        self::assertStringContainsString('kern-form-check__radio', $html);
        self::assertStringContainsString('kern-form-check', $html);
    }

    public function testCheckboxRow(): void
    {
        $form = $this->formFactory->createNamed('terms', CheckboxType::class, null, [
            'label' => 'AGB akzeptieren',
        ]);

        $html = $this->renderRow($form->createView());

        self::assertStringContainsString('kern-form-check', $html);
        self::assertStringContainsString('kern-form-check__checkbox', $html);
        self::assertStringContainsString('type="checkbox"', $html);
        // Label must come from checkbox_radio_label, not be duplicated.
        self::assertSame(1, substr_count($html, 'AGB akzeptieren'));
    }

    public function testFieldErrorsRenderKernErrorMarkup(): void
    {
        $parent = $this->formFactory->createNamedBuilder('', FormType::class)
            ->add('name', TextType::class)
            ->getForm();
        $parent->get('name')->addError(new FormError('Bitte ausfüllen.'));

        $html = $this->renderRow($parent->createView()['name']);

        self::assertStringContainsString('kern-form-input--error', $html);
        self::assertStringContainsString('kern-form-input__input--error', $html);
        self::assertStringContainsString('class="kern-error"', $html);
        self::assertStringContainsString('id="name_error1"', $html);
        self::assertStringContainsString('Bitte ausfüllen.', $html);
    }

    public function testRootFormErrorsRenderKernAlert(): void
    {
        $form = $this->formFactory->createNamedBuilder('registration', FormType::class)
            ->add('name', TextType::class)
            ->getForm();
        $form->addError(new FormError('Etwas ist schiefgelaufen.'));

        $html = $this->renderErrors($form->createView());

        self::assertStringContainsString('kern-alert--danger', $html);
        self::assertStringContainsString('role="alert"', $html);
        self::assertStringContainsString('Etwas ist schiefgelaufen.', $html);
    }

    public function testErrorSummaryTitleIsAHeading(): void
    {
        // The summary alert has following content, so KERN allows a native
        // heading here — and a heading is what lets screen reader users jump
        // to the summary instead of tabbing through the form.
        $html = $this->renderErrors($this->formWithRootError());

        self::assertStringContainsString('<h2 class="kern-title">Das Formular enthält Fehler</h2>', $html);
    }

    public function testErrorSummaryHeadingLevelIsConfigurable(): void
    {
        // The right level depends on the surrounding document outline, which
        // the theme cannot know.
        $this->bootTwig(null, ['kern_error_summary_element' => 'h3']);

        $html = $this->renderErrors($this->formWithRootError());

        self::assertStringContainsString('<h3 class="kern-title">', $html);
        self::assertStringNotContainsString('<h2', $html);
    }

    public function testErrorSummaryTitleIsTranslatable(): void
    {
        $this->bootTwig(new CatalogueTranslator([
            'KernUxFormTheme' => ['Das Formular enthält Fehler' => 'The form contains errors'],
        ]));

        $html = $this->renderErrors($this->formWithRootError());

        self::assertStringContainsString('The form contains errors', $html);
        self::assertStringNotContainsString('Das Formular enthält Fehler', $html);
    }

    public function testErrorSummaryKeepsGermanWithoutACatalogue(): void
    {
        // The message id is the previous hard-coded wording, so applications
        // that never configure the catalogue keep the output they had.
        $this->bootTwig(new CatalogueTranslator([]));

        $html = $this->renderErrors($this->formWithRootError());

        self::assertStringContainsString('Das Formular enthält Fehler', $html);
    }

    public function testOptionalMarkerIsTranslatable(): void
    {
        $this->bootTwig(new CatalogueTranslator([
            'KernUxFormTheme' => ['(optional)' => '(optional)'],
        ]));
        $form = $this->formFactory->createNamed('name', TextType::class, null, ['required' => false]);

        $html = $this->renderLabel($form->createView());

        self::assertStringContainsString('<span class="kern-label__optional">(optional)</span>', $html);
    }

    private function formWithRootError(): \Symfony\Component\Form\FormView
    {
        $form = $this->formFactory->createNamedBuilder('registration', FormType::class)
            ->add('name', TextType::class)
            ->getForm();
        $form->addError(new FormError('Etwas ist schiefgelaufen.'));

        return $form->createView();
    }

    public function testSubmitButton(): void
    {
        $form = $this->formFactory->createNamed('send', SubmitType::class, null, ['label' => 'Absenden']);

        $html = $this->renderWidget($form->createView());

        self::assertStringContainsString('kern-btn', $html);
        self::assertStringContainsString('kern-btn--primary', $html);
        self::assertStringContainsString('<span class="kern-label">Absenden</span>', $html);
    }

    public function testButtonClassFromAttrReplacesPrimaryVariant(): void
    {
        $form = $this->formFactory->createNamed('cancel', SubmitType::class, null, [
            'attr' => ['class' => 'kern-btn--secondary'],
        ]);

        $html = $this->renderWidget($form->createView());

        self::assertStringContainsString('kern-btn--secondary', $html);
        self::assertStringNotContainsString('kern-btn--primary', $html);
    }

    public function testHiddenWidgetGetsNoKernClasses(): void
    {
        $form = $this->formFactory->createNamed('token', HiddenType::class);

        self::assertStringNotContainsString('kern-', $this->renderWidget($form->createView()));
    }

    public function testDisabledFieldRendersDisabledAttribute(): void
    {
        $form = $this->formFactory->createNamed('name', TextType::class, null, ['disabled' => true]);

        self::assertStringContainsString('disabled="disabled"', $this->renderWidget($form->createView()));
    }

    public function testWholeFormRenders(): void
    {
        $form = $this->formFactory->createNamedBuilder('registration', FormType::class)
            ->add('name', TextType::class, ['help' => 'Voller Name'])
            ->add('salutation', ChoiceType::class, [
                'choices' => ['Frau' => 'f', 'Herr' => 'm'],
                'expanded' => true,
            ])
            ->add('terms', CheckboxType::class)
            ->add('send', SubmitType::class)
            ->getForm();

        $html = $this->twig->getRuntime(\Symfony\Component\Form\FormRenderer::class)
            ->renderBlock($form->createView(), 'form');

        self::assertStringContainsString('kern-form-input', $html);
        self::assertStringContainsString('kern-fieldset', $html);
        self::assertStringContainsString('kern-form-check', $html);
        self::assertStringContainsString('kern-btn', $html);
    }
}
