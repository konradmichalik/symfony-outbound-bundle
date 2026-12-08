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

namespace KonradMichalik\OutboundBundle\Tests\Unit\Cache;

use KonradMichalik\Outbound\Runtime\Settings;
use KonradMichalik\Outbound\Support\SystemClock;
use KonradMichalik\OutboundBundle\Cache\LockFactoryCacheLock;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;

final class LockFactoryCacheLockTest extends TestCase
{
    #[Test]
    public function aHeldLockTimesOutAndIsAvailableAgainAfterRelease(): void
    {
        $lock = new LockFactoryCacheLock(new LockFactory(new InMemoryStore()), new SystemClock(), new Settings());

        $first = $lock->acquire('key', 0.1);
        self::assertNotNull($first);
        self::assertFalse($first->waited);
        self::assertNull($lock->acquire('key', 0.1));

        $first->release();
        self::assertNotNull($lock->acquire('key', 0.1));
    }

    #[Test]
    public function unrelatedKeysNeverWaitForEachOther(): void
    {
        $lock = new LockFactoryCacheLock(new LockFactory(new InMemoryStore()), new SystemClock(), new Settings());
        $held = $lock->acquire('one', 0.1);

        self::assertNotNull($lock->acquire('two', 0.1));
        self::assertNotNull($held);
    }
}
