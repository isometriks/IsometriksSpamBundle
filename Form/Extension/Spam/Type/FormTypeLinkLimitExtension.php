<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener\LinkLimitValidationListener;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormTypeLinkLimitExtension extends AbstractTypeExtension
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
        if (!$options['link_limit']) {
            return;
        }

        $builder->addEventSubscriber(new LinkLimitValidationListener(
            $this->translator,
            $this->translationDomain,
            $options['link_limit_max'],
            $options['link_limit_message']
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'link_limit' => $this->defaults['global'],
            'link_limit_max' => $this->defaults['max'],
            'link_limit_message' => $this->defaults['message'],
        ]);

        $resolver->setAllowedTypes('link_limit_max', 'int');
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
