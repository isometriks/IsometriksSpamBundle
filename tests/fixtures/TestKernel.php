<?php

namespace Isometriks\Bundle\SpamBundle\Tests\fixtures;

use Isometriks\Bundle\SpamBundle\IsometriksSpamBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * Configuration for the "isometriks_spam" extension. Set it before
     * booting the kernel; an empty array keeps the bundle defaults.
     */
    public static array $bundleConfig = [];

    public function __construct()
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new IsometriksSpamBundle(),
        ];
    }

    protected function configureContainer(ContainerConfigurator $container, LoaderInterface $loader, ContainerBuilder $builder): void
    {
        $configDir = $this->getConfigDir();

        if (is_file($configDir.'/services.yaml')) {
            $container->import($configDir.'/services.yaml');
            $container->import($configDir.'/{services}_'.$this->environment.'.yaml');
        } else {
            $container->import($configDir.'/{services}.php');
        }

        $builder->loadFromExtension('framework', [
            'secret' => 'foo',
            'test' => true,
            'http_method_override' => true,
            'php_errors' => [
                'log' => true,
            ],
        ]);

        if ([] !== self::$bundleConfig) {
            $builder->loadFromExtension('isometriks_spam', self::$bundleConfig);
        }
    }

    public function getCacheDir(): string
    {
        // One directory per bundle config, so the container is built once per config
        return sys_get_temp_dir().'/isometriks_spam_test/'.md5(serialize(self::$bundleConfig)).'/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/isometriks_spam_test/logs';
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }
}
