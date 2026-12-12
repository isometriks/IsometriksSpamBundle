<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Provider\SignedTimeTokenProvider;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

class SignedTimedSpamValidationListener implements EventSubscriberInterface
{
    private SignedTimeTokenProvider $tokenProvider;
    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private string $fieldName;
    private string $errorMessage;
    private array $options;

    public function __construct(
        SignedTimeTokenProvider $tokenProvider,
        ?TranslatorInterface $translator,
        string $translationDomain,
        string $fieldName,
        string $errorMessage,
        array $options
    ) {
        $this->tokenProvider = $tokenProvider;
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->fieldName = $fieldName;
        $this->errorMessage = $errorMessage;
        $this->options = $options;
    }

    public function preSubmit(FormEvent $event): void
    {
        $form = $event->getForm();
        $data = $event->getData();

        if (!$form->isRoot() || !$form->getConfig()->getOption('compound')) {
            return;
        }

        $token = \is_array($data) ? ($data[$this->fieldName] ?? null) : null;

        if (!$this->tokenProvider->isTokenValid($token, $form->getName(), $this->options)) {
            $errorMessage = $this->errorMessage;

            if (null !== $this->translator) {
                $errorMessage = $this->translator->trans($errorMessage, [], $this->translationDomain);
            }

            $form->addError(new FormError($errorMessage));
        }

        if (\is_array($data)) {
            unset($data[$this->fieldName]);
            $event->setData($data);
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::PRE_SUBMIT => 'preSubmit',
        ];
    }
}
