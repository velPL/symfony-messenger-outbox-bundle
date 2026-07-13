<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures;

use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Velpl\SymfonyMessengerOutboxBundle\SymfonyMessengerOutboxBundle;

final class OutboxBundleKernel extends BaseKernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SymfonyMessengerOutboxBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container) {
            $container->loadFromExtension('framework', [
                'test' => true,
                'messenger' => [
                    'transports' => [
                        'outbox' => 'in-memory://',
                        'async_priority' => 'in-memory://',
                    ],
                ],
            ]);

            $directories = [
                realpath(__DIR__.'/../../src') => 'Velpl\SymfonyMessengerOutboxBundle\\',
                realpath(__DIR__) => 'Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures\\',
            ];

            foreach ($directories as $directory => $classPrefix) {
                $finder = new Finder();
                $finder->files()->in($directory)->name('*.php');

                foreach ($finder as $file) {
                    // Skip the DependencyInjection directory or non-service files
                    if (str_contains($file->getRelativePathname(), 'DependencyInjection')) {
                        continue;
                    }

                    // Convert file path to Class Name (PSR-4 mapping)
                    $relativePath = $file->getRelativePathname();
                    $className = $classPrefix.str_replace(['/', '.php'], ['\\', ''], $relativePath);

                    if (class_exists($className)) {
                        $definition = new Definition($className);
                        $definition->setAutowired(true);
                        $definition->setAutoconfigured(true); // Enforces attribute discovery

                        $container->setDefinition($className, $definition);
                    }
                }
            }
        });
    }
}
