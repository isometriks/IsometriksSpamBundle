<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

class HoneypotValidationListener implements EventSubscriberInterface
{
    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private array $fieldNames;
    private string $errorMessage;

    /**
     * @param string|string[] $fieldNames
     */
    public function __construct(
        ?TranslatorInterface $translator,
        string $translationDomain,
        $fieldNames,
        string $errorMessage
    ) {
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->fieldNames = (array) $fieldNames;
        $this->errorMessage = $errorMessage;
    }

    public function preSubmit(FormEvent $event): void
    {
        $form = $event->getForm();
        $data = $event->getData();

        if ($form->isRoot() && $form->getConfig()->getOption('compound')) {
            $valid = true;

            foreach ($this->fieldNames as $fieldName) {
                if (!isset($data[$fieldName]) || !empty($data[$fieldName])) {
                    $valid = false;
                }

                if (\is_array($data)) {
                    unset($data[$fieldName]);
                }
            }

            if (!$valid) {
                $errorMessage = $this->errorMessage;

                if (null !== $this->translator) {
                    $errorMessage = $this->translator->trans($errorMessage, [], $this->translationDomain);
                }

                $form->addError(new FormError($errorMessage));
            }
        }

        $event->setData($data);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::PRE_SUBMIT => 'preSubmit',
        ];
    }
}
