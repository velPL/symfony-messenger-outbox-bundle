<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Middleware\OutboxPatternMiddleware;

final class OutboxMessageRoutingCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(OutboxPatternMiddleware::class)) {
            throw new ServiceNotFoundException(OutboxPatternMiddleware::class);
        }

        $map = [];

        foreach ($container->findTaggedResourceIds('app.outbox_message') as $id => $tags) {
            $class = $container->getDefinition($id)->getClass();

            foreach ($tags as $tag) {
                $map[$class] = $tag['transport'];
            }
        }

        $container->setParameter('app.outbox_transport_map', $map);

        $container->getDefinition(OutboxPatternMiddleware::class)
            ->setArgument('$outboxTransportMap', $map)
        ;
    }
}
