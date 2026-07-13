<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\DependencyInjection\OutboxMessageRoutingCompilerPass;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Middleware\OutboxPatternMiddleware;
use Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures\OutboxedMessage;

/**
 * @internal
 *
 * @coversNothing
 */
final class OutboxMessageRoutingPassTest extends TestCase
{
    #[Test]
    public function itInjectsTheComputedMapIntoTheMiddlewareDefinition(): void
    {
        $container = new ContainerBuilder();

        $tagged = new Definition(OutboxedMessage::class);
        $tagged->addResourceTag('app.outbox_message', ['transport' => 'async_priority']);
        $container->setDefinition(OutboxedMessage::class, $tagged);

        $container->setDefinition(OutboxPatternMiddleware::class, new Definition(OutboxPatternMiddleware::class));

        (new OutboxMessageRoutingCompilerPass())->process($container);

        $middlewareDefinition = $container->getDefinition(OutboxPatternMiddleware::class);

        self::assertSame(
            [OutboxedMessage::class => 'async_priority'],
            $middlewareDefinition->getArgument('$outboxTransportMap'),
        );
        self::assertSame(
            [OutboxedMessage::class => 'async_priority'],
            $container->getParameter('app.outbox_transport_map'),
        );
    }

    #[Test]
    public function itThrowsWhenTheMiddlewareServiceIsNotRegistered(): void
    {
        $this->expectException(ServiceNotFoundException::class);

        (new OutboxMessageRoutingCompilerPass())->process(new ContainerBuilder());
    }
}
