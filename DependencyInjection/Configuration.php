<?php

namespace Isometriks\Bundle\SpamBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('isometriks_spam');

        $treeBuilder
            ->getRootNode()
            ->children()
                ->arrayNode('timed')
                    ->canBeDisabled()
                    ->children()
                        ->scalarNode('min')->defaultValue(7)->end()
                        ->scalarNode('max')->defaultValue(3600)->end()
                        ->booleanNode('global')->defaultFalse()->end()
                        ->scalarNode('message')
                            ->defaultValue('You are doing that too quickly')->end()
                        ->enumNode('storage')
                            ->info('Where the form render time is kept: in the session, or in a signed hidden field (no session needed)')
                            ->values(['session', 'field'])
                            ->defaultValue('session')
                        ->end()
                        ->scalarNode('field')
                            ->info('Name of the hidden field, only used with "storage: field"')
                            ->defaultValue('form_time')
                        ->end()
                        ->scalarNode('secret')
                            ->info('Secret used to sign the hidden field, only used with "storage: field"')
                            ->defaultValue('%kernel.secret%')
                        ->end()
                    ->end()
                ->end()

                ->arrayNode('honeypot')
                    ->canBeDisabled()
                    ->children()
                        ->arrayNode('field')
                            ->info('One field name, or a list of names to add several honeypot fields')
                            ->beforeNormalization()->castToArray()->end()
                            ->requiresAtLeastOneElement()
                            ->scalarPrototype()->cannotBeEmpty()->end()
                            ->defaultValue(['email_address'])
                        ->end()
                        ->booleanNode('use_class')->defaultFalse()->end()
                        ->scalarNode('hide_class')->defaultValue('hidden')->end()
                        ->scalarNode('style')
                            ->info('Inline style that hides the field when "use_class" is false')
                            ->defaultValue('display:none')
                        ->end()
                        ->booleanNode('global')->defaultFalse()->end()
                        ->scalarNode('message')
                            ->defaultValue('Form fields are invalid')->end()
                    ->end()
                ->end()

                ->arrayNode('link_limit')
                    ->canBeDisabled()
                    ->children()
                        ->integerNode('max')
                            ->info('How many different links a submission may contain')
                            ->min(0)
                            ->defaultValue(0)
                        ->end()
                        ->booleanNode('global')->defaultFalse()->end()
                        ->scalarNode('message')
                            ->defaultValue('Your message contains too many links')->end()
                    ->end()
                ->end()

                ->arrayNode('js_check')
                    ->canBeDisabled()
                    ->children()
                        ->scalarNode('field')->defaultValue('js_check')->end()
                        ->booleanNode('global')->defaultFalse()->end()
                        ->scalarNode('message')
                            ->defaultValue('Please enable JavaScript to submit this form')->end()
                    ->end()
                ->end()

                ->arrayNode('rate_limit')
                    ->canBeDisabled()
                    ->children()
                        ->integerNode('limit')
                            ->info('How many submissions one IP address may make per form within the interval')
                            ->min(1)
                            ->defaultValue(5)
                        ->end()
                        ->scalarNode('interval')->defaultValue('10 minutes')->end()
                        ->booleanNode('global')->defaultFalse()->end()
                        ->scalarNode('message')
                            ->defaultValue('Too many submissions, please try again later')->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
