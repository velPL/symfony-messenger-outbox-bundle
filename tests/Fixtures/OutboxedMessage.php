<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures;

use Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Attribute\AsOutboxTransport;

#[AsOutboxTransport('async_priority')]
final readonly class OutboxedMessage
{
}
