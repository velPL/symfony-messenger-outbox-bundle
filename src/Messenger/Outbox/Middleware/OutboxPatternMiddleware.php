<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Middleware;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\SentStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;

final readonly class OutboxPatternMiddleware implements MiddlewareInterface
{
    /**
     * @param array<string, string> $outboxTransportMap
     */
    public function __construct(
        #[AutowireLocator('messenger.receiver', indexAttribute: 'alias')]
        private ContainerInterface $transportLocator,
        private array $outboxTransportMap = [], // provided automatically by OutboxMessageRoutingCompilerPass
        private string $outboxTransportName = 'outbox',
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $target = $this->outboxTransportMap[$envelope->getMessage()::class] ?? null;

        if (null === $target) {
            return $stack->next()->handle($envelope, $stack);
        }

        $received = $envelope->last(ReceivedStamp::class);

        if (null === $received) {
            return $stack->next()->handle($envelope->with(new TransportNamesStamp($this->outboxTransportName)), $stack);
        }

        if ($received->getTransportName() !== $this->outboxTransportName) {
            return $stack->next()->handle($envelope, $stack);
        }

        $this->transportLocator->get($target)->send(
            $envelope->withoutAll(ReceivedStamp::class)
                ->withoutAll(TransportMessageIdStamp::class)
                ->withoutAll(SentStamp::class),
        );

        return $envelope;
    }
}
