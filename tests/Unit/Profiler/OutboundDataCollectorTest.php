<?php

declare(strict_types=1);

/*
 * This file is part of the "symfony-outbound-bundle" Symfony bundle.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\OutboundBundle\Tests\Unit\Profiler;

use KonradMichalik\Outbound\Observer\CallRecord;
use KonradMichalik\OutboundBundle\Profiler\OutboundDataCollector;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{Request, Response};

final class OutboundDataCollectorTest extends TestCase
{
    #[Test]
    public function callsAfterTheResponseReachTheStoredProfile(): void
    {
        $collector = new OutboundDataCollector();
        $collector->collect(new Request(), new Response());
        // Profiler::collect() keeps a clone and calls lateCollect() on it at kernel.terminate.
        $stored = clone $collector;

        $collector->observe(new CallRecord('ContactsApi::find', 'crm', 'GET', 'https://crm.example.com/contacts/1', 200, 0.01, 0, null, null));
        $stored->lateCollect();

        self::assertSame(1, $stored->getCallCount());
    }
}
