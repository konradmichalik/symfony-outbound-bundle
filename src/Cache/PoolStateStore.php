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

namespace KonradMichalik\OutboundBundle\Cache;

use KonradMichalik\Outbound\Resilience\StateStore;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Psr16Cache;

use function is_array;

/**
 * PoolStateStore.
 *
 * Shared state on a cache pool. Use a pool that all servers share, such as Redis,
 * when several servers run the application. Writes go through Psr16Cache, which saves
 * without reading the item first; php-outbound writes ETags and quotas on many calls.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class PoolStateStore implements StateStore
{
    private Psr16Cache $cache;

    public function __construct(CacheItemPoolInterface $pool)
    {
        $this->cache = new Psr16Cache($pool);
    }

    public function get(string $key): ?array
    {
        $value = $this->cache->get(PoolKey::key($key));

        /* @var array<string, mixed>|null $value */
        return is_array($value) ? $value : null;
    }

    public function set(string $key, array $value, int $ttl): void
    {
        $this->cache->set(PoolKey::key($key), $value, $ttl);
    }

    public function delete(string $key): void
    {
        $this->cache->delete(PoolKey::key($key));
    }
}
