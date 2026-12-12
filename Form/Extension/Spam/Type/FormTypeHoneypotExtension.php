<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener\HoneypotValidationListener;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormTypeHoneypotExtension extends AbstractTypeExtension
{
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
        if (!$options['honeypot']) {
            return;
        }

        $builder
            ->setAttribute('honeypot_factory', $builder->getFormFactory())
            ->addEventSubscriber(new HoneypotValidationListener(
                $this->translator,
                $this->translationDomain,
                $options['honeypot_field'],
                $options['honeypot_message']
            ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['honeypot'] && !$view->parent && $options['compound']) {
            $formOptions = [
                'mapped' => false,
                'label' => false,
                'required' => false,
                'attr' => [
                    'aria-hidden' => 'true',
                    'aria-label' => '',
                    'autocomplete' => 'off',
                    'tabindex' => '-1',
                ],
            ];

            if ($options['honeypot_use_class']) {
                $formOptions['attr']['class'] = $options['honeypot_hide_class'];
            } else {
                $formOptions['attr']['style'] = $options['honeypot_style'];
            }

            $factory = $form->getConfig()->getAttribute('honeypot_factory');

            foreach ((array) $options['honeypot_field'] as $field) {
                if ($form->has($field)) {
                    throw new \RuntimeException(\sprintf('Honeypot field "%s" is already in use.', $field));
                }

                $formOptions['attr']['aria-label'] = $field;
                $honeypotForm = $factory->createNamed($field, TextType::class, null, $formOptions);

                $view->children[$field] = $honeypotForm->createView($view);
            }
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'honeypot' => $this->defaults['global'],
            'honeypot_use_class' => $this->defaults['use_class'],
            'honeypot_hide_class' => $this->defaults['hide_class'],
            'honeypot_style' => $this->defaults['style'] ?? 'display:none',
            'honeypot_field' => $this->defaults['field'],
            'honeypot_message' => $this->defaults['message'],
        ]);

        $resolver->setAllowedTypes('honeypot_field', ['string', 'string[]']);
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
