<?php

declare(strict_types=1);

namespace Velpl\SymfonyMessengerOutboxBundle\Tests\Integration;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures\OutboxBundleKernel;
use Velpl\SymfonyMessengerOutboxBundle\Tests\Fixtures\OutboxedMessage;

/**
 * @internal
 *
 * @coversNothing
 */
final class SymfonyMessengerOutboxBundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return OutboxBundleKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        self::ensureKernelShutdown();
    }

    #[Test]
    public function theAttributeGetsWiredIntoTheCompiledTransportMap(): void
    {
        self::bootKernel();

        $map = self::getContainer()->getParameter('app.outbox_transport_map');

        self::assertSame('async_priority', $map[OutboxedMessage::class] ?? null);
    }
}
