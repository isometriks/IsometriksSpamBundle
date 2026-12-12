<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener\JsCheckValidationListener;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Adds an empty hidden field that JavaScript fills in as soon as the visitor
 * touches the form. Clients that post the form without running JavaScript
 * leave it empty and are rejected.
 */
class FormTypeJsCheckExtension extends AbstractTypeExtension
{
    /**
     * Events that bubble up from the fields, so the handlers work whether the
     * attributes end up on the <form> tag or on the form's container element.
     */
    private const EVENTS = ['onkeydown', 'oninput', 'onpointerdown', 'ontouchstart', 'onclick', 'onsubmit'];

    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private array $defaults;

    public function __construct(
        ?TranslatorInterface $translator,
        string $translationDomain,
        array $defaults
    ) {
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->defaults = $defaults;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$options['js_check']) {
            return;
        }

        $builder
            ->setAttribute('js_check_factory', $builder->getFormFactory())
            ->addEventSubscriber(new JsCheckValidationListener(
                $this->translator,
                $this->translationDomain,
                $options['js_check_field'],
                $this->createToken($builder->getName(), $options['js_check_field']),
                $options['js_check_message']
            ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (!$options['js_check'] || $view->parent || !$options['compound']) {
            return;
        }

        $field = $options['js_check_field'];

        if ($form->has($field)) {
            throw new \RuntimeException(\sprintf('JavaScript check field "%s" is already in use.', $field));
        }

        $factory = $form->getConfig()->getAttribute('js_check_factory');
        $fieldView = $factory
            ->createNamed($field, HiddenType::class, null, [
                'mapped' => false,
                'attr' => ['data-token' => $this->createToken($form->getName(), $field)],
            ])
            ->createView($view);

        $view->children[$field] = $fieldView;

        $script = \sprintf(
            "var e=document.getElementById('%s');if(e&&!e.value){e.value=e.getAttribute('data-token')}",
            $fieldView->vars['id']
        );

        foreach (self::EVENTS as $event) {
            $existing = $view->vars['attr'][$event] ?? '';
            $view->vars['attr'][$event] = '' === $existing ? $script : rtrim($existing, '; ').';'.$script;
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'js_check' => $this->defaults['global'],
            'js_check_field' => $this->defaults['field'],
            'js_check_message' => $this->defaults['message'],
        ]);
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    /**
     * The token is not a secret: it only has to be something a client cannot
     * send without reading it from the page and copying it into the field.
     */
    private function createToken(string $formName, string $field): string
    {
        return substr(hash('sha256', 'isometriks_spam.js_check.'.$formName.'.'.$field), 0, 32);
    }
}
