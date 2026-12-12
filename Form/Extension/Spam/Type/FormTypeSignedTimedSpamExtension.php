<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener\SignedTimedSpamValidationListener;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Provider\SignedTimeTokenProvider;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Timed spam prevention that keeps the render time in a signed hidden field
 * instead of the session. Used when "isometriks_spam.timed.storage" is "field".
 */
class FormTypeSignedTimedSpamExtension extends AbstractTypeExtension
{
    private SignedTimeTokenProvider $tokenProvider;
    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private array $defaults;

    public function __construct(
        SignedTimeTokenProvider $tokenProvider,
        ?TranslatorInterface $translator,
        string $translationDomain,
        array $defaults
    ) {
        $this->tokenProvider = $tokenProvider;
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->defaults = $defaults;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$options['timed_spam']) {
            return;
        }

        $builder
            ->setAttribute('timed_spam_factory', $builder->getFormFactory())
            ->addEventSubscriber(new SignedTimedSpamValidationListener(
                $this->tokenProvider,
                $this->translator,
                $this->translationDomain,
                $options['timed_spam_field'],
                $options['timed_spam_message'],
                [
                    'min' => $options['timed_spam_min'],
                    'max' => $options['timed_spam_max'],
                ]
            ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (!$options['timed_spam'] || $view->parent || !$options['compound']) {
            return;
        }

        $field = $options['timed_spam_field'];

        if ($form->has($field)) {
            throw new \RuntimeException(\sprintf('Timed spam field "%s" is already in use.', $field));
        }

        $factory = $form->getConfig()->getAttribute('timed_spam_factory');
        $view->children[$field] = $factory
            ->createNamed($field, HiddenType::class, $this->tokenProvider->createToken($form->getName()), [
                'mapped' => false,
            ])
            ->createView($view);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'timed_spam' => $this->defaults['global'],
            'timed_spam_min' => $this->defaults['min'],
            'timed_spam_max' => $this->defaults['max'],
            'timed_spam_message' => $this->defaults['message'],
            'timed_spam_field' => $this->defaults['field'],
        ]);
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
