<?php

declare(strict_types=1);

/*
 * This file is part of the "outbound-bundle" Composer package.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\OutboundBundle\Cache;

use KonradMichalik\Outbound\Cache\{CacheLock, CacheLockHandle};
use KonradMichalik\Outbound\Support\Clock;
use Symfony\Component\Lock\LockFactory;

use function hash;

/**
 * LockFactoryCacheLock.
 *
 * Uses symfony/lock. The default flock store only coordinates processes on one server.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class LockFactoryCacheLock implements CacheLock
{
    private const POLL_INTERVAL = 0.05;
    private const TTL = 30.0;

    public function __construct(
        private LockFactory $locks,
        private Clock $clock,
    ) {}

    public function acquire(string $key, float $timeout): ?CacheLockHandle
    {
        $lock = $this->locks->createLock('outbound_'.hash('xxh128', $key), self::TTL, false);
        $deadline = $this->clock->now() + $timeout;
        $waited = false;
        while (true) {
            if ($lock->acquire(false)) {
                return new CacheLockHandle(static function () use ($lock): void {
                    $lock->release();
                }, $waited);
            }
            if ($this->clock->now() >= $deadline) {
                return null;
            }
            $waited = true;
            $this->clock->sleep(self::POLL_INTERVAL);
        }
    }
}
