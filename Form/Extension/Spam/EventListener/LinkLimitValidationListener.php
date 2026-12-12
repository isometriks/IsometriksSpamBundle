<?php

namespace Isometriks\Bundle\SpamBundle\Form\Extension\Spam\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class LinkLimitValidationListener implements EventSubscriberInterface
{
    /**
     * Anything starting with a scheme or "www.", up to whitespace or a
     * character that ends a link in HTML or BBCode markup.
     */
    private const LINK_PATTERN = '~(?:https?://|ftp://|www\.)[^\s<>"\'\[\]]+~i';

    private ?TranslatorInterface $translator;
    private string $translationDomain;
    private int $max;
    private string $errorMessage;

    public function __construct(
        ?TranslatorInterface $translator,
        string $translationDomain,
        int $max,
        string $errorMessage
    ) {
        $this->translator = $translator;
        $this->translationDomain = $translationDomain;
        $this->max = $max;
        $this->errorMessage = $errorMessage;
    }

    public function preSubmit(FormEvent $event): void
    {
        $form = $event->getForm();

        if (!$form->isRoot() || !$form->getConfig()->getOption('compound')) {
            return;
        }

        $links = [];
        $this->collectLinks($event->getData(), $form, $links);

        if (\count($links) > $this->max) {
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

    /**
     * Collects the different links found in the submitted data. The same
     * address repeated, or written both as markup and as text, counts once.
     */
    private function collectLinks($data, ?FormInterface $form, array &$links): void
    {
        if (\is_string($data)) {
            if (preg_match_all(self::LINK_PATTERN, $data, $matches)) {
                foreach ($matches[0] as $link) {
                    $link = preg_replace('~^(?:[a-z]+://)?(?:www\.)?~i', '', $link);
                    $links[strtolower(rtrim($link, '/.,;:!?)'))] = true;
                }
            }

            return;
        }

        if (!\is_array($data)) {
            return;
        }

        foreach ($data as $name => $value) {
            $child = null !== $form && $form->has((string) $name) ? $form->get((string) $name) : null;

            // A URL field is there to hold a link
            if (null !== $child && $this->isUrlField($child)) {
                continue;
            }

            $this->collectLinks($value, $child, $links);
        }
    }

    private function isUrlField(FormInterface $form): bool
    {
        for ($type = $form->getConfig()->getType(); null !== $type; $type = $type->getParent()) {
            if ($type->getInnerType() instanceof UrlType) {
                return true;
            }
        }

        return false;
    }
}
