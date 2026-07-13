<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle;

use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Attribute\AsOutboxTransport;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\DependencyInjection\OutboxMessageRoutingCompilerPass;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Middleware\OutboxPatternMiddleware;

final class SymfonyMessengerOutboxBundle extends AbstractBundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerAttributeForAutoconfiguration(
            AsOutboxTransport::class,
            static function (ChildDefinition $definition, AsOutboxTransport $attribute): void {
                $definition->addResourceTag('app.outbox_message', ['transport' => $attribute->transport]);
            },
        );

        $container->addCompilerPass(new OutboxMessageRoutingCompilerPass());
    }

    /**
     * @param array<string, string|bool> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $outboxPatternMiddlewareDefinition = new Definition(OutboxPatternMiddleware::class);
        $outboxPatternMiddlewareDefinition->setArgument('$outboxTransportMap', '%app.outbox_transport_map%');
        $outboxPatternMiddlewareDefinition->setArgument(
            '$transportLocator',
            new ServiceLocatorArgument(
                new TaggedIteratorArgument('messenger.receiver', 'alias')
            )
        );

        $container->setDefinition(OutboxPatternMiddleware::class, $outboxPatternMiddlewareDefinition);
    }
}
