<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener\RateLimitValidationListener;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormTypeRateLimitExtension extends AbstractTypeExtension
{
    private ?RateLimiterFactory $limiterFactory;
    private RequestStack $requestStack;
    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private array $defaults;

    public function __construct(
        ?RateLimiterFactory $limiterFactory,
        RequestStack $requestStack,
        ?TranslatorInterface $translator,
        string $translationDomain,
        array $defaults
    ) {
        $this->limiterFactory = $limiterFactory;
        $this->requestStack = $requestStack;
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->defaults = $defaults;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$options['rate_limit']) {
            return;
        }

        if (null === $this->limiterFactory) {
            throw new \LogicException('The "rate_limit" form option needs the RateLimiter component. Try running "composer require symfony/rate-limiter".');
        }

        $builder->addEventSubscriber(new RateLimitValidationListener(
            $this->limiterFactory,
            $this->requestStack,
            $this->translator,
            $this->translationDomain,
            $options['rate_limit_message']
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'rate_limit' => $this->defaults['global'],
            'rate_limit_message' => $this->defaults['message'],
        ]);
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
