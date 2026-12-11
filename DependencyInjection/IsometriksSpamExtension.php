<?php

namespace Isometriks\Bundle\SpamBundle\DependencyInjection;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Provider\SessionTimedSpamProvider;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeHoneypotExtension;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeTimedSpamExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Form\Extension\Core\Type\FormType;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link https://symfony.com/doc/current/bundles/extension.html}
 */
class IsometriksSpamExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $this->processTimedConfig($config['timed'], $container);
        $this->processHoneypotConfig($config['honeypot'], $container);
    }

    private function processTimedConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $container
            ->register('isometriks_spam.form.extension.provider.timed_spam', SessionTimedSpamProvider::class)
            ->addArgument(new Reference('request_stack'));

        $container
            ->register('isometriks_spam.form.extension.type.timed_spam', FormTypeTimedSpamExtension::class)
            ->addTag('form.type_extension', ['extended_type' => FormType::class])
            ->addArgument(new Reference('isometriks_spam.form.extension.provider.timed_spam'))
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument([
                'min' => $config['min'],
                'max' => $config['max'],
                'global' => $config['global'],
                'message' => $config['message'],
            ]);
    }

    private function processHoneypotConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $container
            ->register('isometriks_spam.form.extension.type.honeypot', FormTypeHoneypotExtension::class)
            ->addTag('form.type_extension', ['extended_type' => FormType::class])
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument([
                'field' => $config['field'],
                'use_class' => $config['use_class'],
                'hide_class' => $config['hide_class'],
                'global' => $config['global'],
                'message' => $config['message'],
            ]);
    }
}
