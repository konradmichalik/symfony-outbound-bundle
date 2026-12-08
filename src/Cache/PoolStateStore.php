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

use KonradMichalik\Outbound\Resilience\StateStore;
use Psr\Cache\CacheItemPoolInterface;

use function is_array;

/**
 * PoolStateStore.
 *
 * Shared state on a cache pool. Use a pool that all servers share, such as Redis,
 * when several servers run the application.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class PoolStateStore implements StateStore
{
    public function __construct(
        private CacheItemPoolInterface $pool,
    ) {}

    public function get(string $key): ?array
    {
        $item = $this->pool->getItem(PoolKey::key($key));
        $value = $item->isHit() ? $item->get() : null;

        /** @var array<string, mixed>|null $value */
        return is_array($value) ? $value : null;
    }

    public function set(string $key, array $value, int $ttl): void
    {
        $this->pool->save($this->pool->getItem(PoolKey::key($key))->set($value)->expiresAfter($ttl));
    }

    public function delete(string $key): void
    {
        $this->pool->deleteItem(PoolKey::key($key));
    }
}
