<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

class JsCheckValidationListener implements EventSubscriberInterface
{
    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private string $fieldName;
    private string $token;
    private string $errorMessage;

    public function __construct(
        ?TranslatorInterface $translator,
        string $translationDomain,
        string $fieldName,
        string $token,
        string $errorMessage
    ) {
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->fieldName = $fieldName;
        $this->token = $token;
        $this->errorMessage = $errorMessage;
    }

    public function preSubmit(FormEvent $event): void
    {
        $form = $event->getForm();
        $data = $event->getData();

        if (!$form->isRoot() || !$form->getConfig()->getOption('compound')) {
            return;
        }

        $submitted = \is_array($data) ? ($data[$this->fieldName] ?? null) : null;

        if (!\is_string($submitted) || !hash_equals($this->token, $submitted)) {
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
