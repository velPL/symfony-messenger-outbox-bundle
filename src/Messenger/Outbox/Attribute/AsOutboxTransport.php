<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Messenger\Outbox\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsOutboxTransport
{
    public function __construct(public string $transport)
    {
    }
}
