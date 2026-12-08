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

use KonradMichalik\Outbound\Cache\{CacheEntry, ResponseCache};
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;
use Symfony\Contracts\Cache\ItemInterface;

use function is_array;

/**
 * PoolResponseCache.
 *
 * Response cache on a tag aware pool. Entries are arrays of scalars holding the raw
 * body, never serialized objects.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class PoolResponseCache implements ResponseCache
{
    public function __construct(
        private TagAwareAdapterInterface $pool,
    ) {}

    public function get(string $key): ?CacheEntry
    {
        $item = $this->pool->getItem(PoolKey::key($key));
        $data = $item->isHit() ? $item->get() : null;

        /** @var array<string, mixed>|null $data */
        return is_array($data) ? CacheEntry::fromArray($data) : null;
    }

    public function set(string $key, CacheEntry $entry, int $lifetime, array $tags): void
    {
        $item = $this->pool->getItem(PoolKey::key($key));
        $item->set($entry->toArray())->expiresAfter($lifetime);
        if ($item instanceof ItemInterface) {
            $item->tag(PoolKey::tags($tags));
        }
        $this->pool->save($item);
    }

    public function flushTags(array $tags): void
    {
        if ([] !== $tags) {
            $this->pool->invalidateTags(PoolKey::tags($tags));
        }
    }
}
