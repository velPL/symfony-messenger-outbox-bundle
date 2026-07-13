<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Middleware\OutboxPatternMiddleware;
use Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures\OutboxedMessage;
use Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures\PlainMessage;

/**
 * @internal
 *
 * @coversNothing
 */
final class OutboxRoutingMiddlewareTest extends TestCase
{
    #[Test]
    public function itIgnoresMessagesNotInTheOutboxMap(): void
    {
        $envelope = new Envelope(new PlainMessage());
        $expected = new Envelope(new PlainMessage());

        $stack = $this->createMock(StackInterface::class);
        $next = $this->createMock(MiddlewareInterface::class);
        $next->expects($this->once())->method('handle')->with($envelope)->willReturn($expected);
        $stack->expects($this->once())->method('next')->willReturn($next);

        $locator = $this->createMock(ContainerInterface::class);
        $locator->expects($this->never())->method('get');

        $middleware = new OutboxPatternMiddleware($locator, [], 'outbox');

        self::assertSame($expected, $middleware->handle($envelope, $stack));
    }

    #[Test]
    public function itForcesTheFirstDispatchIntoTheOutboxTransport(): void
    {
        $envelope = new Envelope(new OutboxedMessage());
        $expected = new Envelope(new OutboxedMessage());

        $next = $this->createMock(MiddlewareInterface::class);
        $next->expects($this->once())
            ->method('handle')
            ->with(self::callback(
                fn (Envelope $e): bool => ['outbox'] === $e->last(TransportNamesStamp::class)?->getTransportNames()
            ))
            ->willReturn($expected)
        ;

        $stack = $this->createMock(StackInterface::class);
        $stack->expects($this->once())->method('next')->willReturn($next);

        $locator = $this->createMock(ContainerInterface::class);
        $locator->expects($this->never())->method('get');

        $middleware = new OutboxPatternMiddleware($locator, [OutboxedMessage::class => 'async_priority'], 'outbox');

        self::assertSame($expected, $middleware->handle($envelope, $stack));
    }

    #[Test]
    public function itPassesThroughWhenConsumedFromTheRealTransport(): void
    {
        $envelope = (new Envelope(new OutboxedMessage()))->with(new ReceivedStamp('async_priority'));
        $expected = new Envelope(new OutboxedMessage());

        $next = $this->createMock(MiddlewareInterface::class);
        $next->expects($this->once())->method('handle')->with($envelope)->willReturn($expected);

        $stack = $this->createMock(StackInterface::class);
        $stack->expects($this->once())->method('next')->willReturn($next);

        $locator = $this->createMock(ContainerInterface::class);
        $locator->expects($this->never())->method('get');

        $middleware = new OutboxPatternMiddleware($locator, [OutboxedMessage::class => 'async_priority'], 'outbox');

        self::assertSame($expected, $middleware->handle($envelope, $stack));
    }

    #[Test]
    public function itRelaysFromOutboxToTheRealTransportAndStopsPropagation(): void
    {
        $message = new OutboxedMessage();
        $envelope = (new Envelope($message))->with(new ReceivedStamp('outbox'));

        $sender = $this->createMock(SenderInterface::class);
        $sender->expects($this->once())
            ->method('send')
            ->with(self::callback(
                fn (Envelope $e): bool => $e->getMessage() === $message && null === $e->last(ReceivedStamp::class)
            ))
            ->willReturnArgument(0)
        ;

        $locator = $this->createMock(ContainerInterface::class);
        $locator->expects($this->once())->method('get')->with('async_priority')->willReturn($sender);

        $stack = $this->createMock(StackInterface::class);
        $stack->expects($this->never())->method('next');

        $middleware = new OutboxPatternMiddleware($locator, [OutboxedMessage::class => 'async_priority'], 'outbox');

        self::assertSame($envelope, $middleware->handle($envelope, $stack));
    }

    #[Test]
    public function itLetsSenderFailuresPropagateSoTheWorkerCanRetry(): void
    {
        $envelope = (new Envelope(new OutboxedMessage()))->with(new ReceivedStamp('outbox'));

        $sender = $this->createStub(SenderInterface::class);
        $sender->method('send')->willThrowException(new \RuntimeException('transport unreachable'));

        $locator = $this->createStub(ContainerInterface::class);
        $locator->method('get')->willReturn($sender);

        $stack = $this->createMock(StackInterface::class);
        $stack->expects($this->never())->method('next');

        $middleware = new OutboxPatternMiddleware($locator, [OutboxedMessage::class => 'async_priority'], 'outbox');

        $this->expectException(\RuntimeException::class);
        $middleware->handle($envelope, $stack);
    }
}
