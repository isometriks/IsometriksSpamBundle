<?php

namespace Isometriks\Bundle\SpamBundle\DependencyInjection;

use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Provider\SessionTimedSpamProvider;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Provider\SignedTimeTokenProvider;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeHoneypotExtension;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeJsCheckExtension;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeLinkLimitExtension;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeRateLimitExtension;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeSignedTimedSpamExtension;
use Isometriks\Bundle\SpamBundle\Form\Extension\Spam\Type\FormTypeTimedSpamExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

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
        $this->processLinkLimitConfig($config['link_limit'], $container);
        $this->processJsCheckConfig($config['js_check'], $container);
        $this->processRateLimitConfig($config['rate_limit'], $container);
    }

    private function processTimedConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $defaults = [
            'min' => $config['min'],
            'max' => $config['max'],
            'global' => $config['global'],
            'message' => $config['message'],
        ];

        if ('field' === $config['storage']) {
            $container
                ->register('isometriks_spam.form.extension.provider.signed_time_token', SignedTimeTokenProvider::class)
                ->addArgument($config['secret']);

            $this->registerTypeExtension($container, 'timed_spam', FormTypeSignedTimedSpamExtension::class)
                ->addArgument(new Reference('isometriks_spam.form.extension.provider.signed_time_token'))
                ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
                ->addArgument('%validator.translation_domain%')
                ->addArgument($defaults + ['field' => $config['field']]);

            return;
        }

        $container
            ->register('isometriks_spam.form.extension.provider.timed_spam', SessionTimedSpamProvider::class)
            ->addArgument(new Reference('request_stack'));

        $this->registerTypeExtension($container, 'timed_spam', FormTypeTimedSpamExtension::class)
            ->addArgument(new Reference('isometriks_spam.form.extension.provider.timed_spam'))
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument($defaults);
    }

    private function processHoneypotConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $this->registerTypeExtension($container, 'honeypot', FormTypeHoneypotExtension::class)
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument([
                // A single name stays a string, as it was before lists were supported
                'field' => 1 === \count($config['field']) ? reset($config['field']) : array_values($config['field']),
                'use_class' => $config['use_class'],
                'hide_class' => $config['hide_class'],
                'style' => $config['style'],
                'global' => $config['global'],
                'message' => $config['message'],
            ]);
    }

    private function processLinkLimitConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $this->registerTypeExtension($container, 'link_limit', FormTypeLinkLimitExtension::class)
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument([
                'max' => $config['max'],
                'global' => $config['global'],
                'message' => $config['message'],
            ]);
    }

    private function processJsCheckConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $this->registerTypeExtension($container, 'js_check', FormTypeJsCheckExtension::class)
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument([
                'field' => $config['field'],
                'global' => $config['global'],
                'message' => $config['message'],
            ]);
    }

    private function processRateLimitConfig(array $config, ContainerBuilder $container): void
    {
        if (!$this->isConfigEnabled($container, $config)) {
            return;
        }

        $limiter = null;

        // symfony/rate-limiter is optional. Without it the form option still
        // exists, and using it explains what to install.
        if (class_exists(RateLimiterFactory::class)) {
            $container
                ->register('isometriks_spam.rate_limiter.storage', CacheStorage::class)
                ->addArgument(new Reference('cache.app'));

            $container
                ->register('isometriks_spam.rate_limiter', RateLimiterFactory::class)
                ->addArgument([
                    'id' => 'isometriks_spam',
                    'policy' => 'sliding_window',
                    'limit' => $config['limit'],
                    'interval' => $config['interval'],
                ])
                ->addArgument(new Reference('isometriks_spam.rate_limiter.storage'));

            $limiter = new Reference('isometriks_spam.rate_limiter');
        }

        $this->registerTypeExtension($container, 'rate_limit', FormTypeRateLimitExtension::class)
            ->addArgument($limiter)
            ->addArgument(new Reference('request_stack'))
            ->addArgument(new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->addArgument('%validator.translation_domain%')
            ->addArgument([
                'global' => $config['global'],
                'message' => $config['message'],
            ]);
    }

    private function registerTypeExtension(ContainerBuilder $container, string $name, string $class): Definition
    {
        return $container
            ->register('isometriks_spam.form.extension.type.'.$name, $class)
            ->addTag('form.type_extension', ['extended_type' => FormType::class]);
    }
}
