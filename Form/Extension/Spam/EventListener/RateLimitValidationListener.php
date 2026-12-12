<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Contracts\Translation\TranslatorInterface;

class RateLimitValidationListener implements EventSubscriberInterface
{
    private RateLimiterFactory $limiterFactory;
    private RequestStack $requestStack;
    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private string $errorMessage;

    public function __construct(
        RateLimiterFactory $limiterFactory,
        RequestStack $requestStack,
        ?TranslatorInterface $translator,
        string $translationDomain,
        string $errorMessage
    ) {
        $this->limiterFactory = $limiterFactory;
        $this->requestStack = $requestStack;
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->errorMessage = $errorMessage;
    }

    public function preSubmit(FormEvent $event): void
    {
        $form = $event->getForm();

        if (!$form->isRoot() || !$form->getConfig()->getOption('compound')) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $ip = null !== $request ? $request->getClientIp() : null;

        // Nothing to count against outside of a request
        if (null === $ip) {
            return;
        }

        $limiter = $this->limiterFactory->create($form->getName().'|'.$ip);

        if (!$limiter->consume(1)->isAccepted()) {
            $errorMessage = $this->errorMessage;

            if (null !== $this->translator) {
                $errorMessage = $this->translator->trans($errorMessage, [], $this->translationDomain);
            }

            $form->addError(new FormError($errorMessage));
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::PRE_SUBMIT => 'preSubmit',
        ];
    }
}
