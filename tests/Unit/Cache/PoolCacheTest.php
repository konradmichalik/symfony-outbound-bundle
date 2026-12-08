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

use KonradMichalik\Outbound\Cache\CacheEntry;
use KonradMichalik\OutboundBundle\Cache\{PoolKey, PoolResponseCache, PoolStateStore};
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\{ArrayAdapter, TagAwareAdapter};

final class PoolCacheTest extends TestCase
{
    #[Test]
    public function responseCacheStoresEntriesUnderKeysWithReservedCharacters(): void
    {
        $cache = new PoolResponseCache(new TagAwareAdapter(new ArrayAdapter()));
        $entry = new CacheEntry(200, '{"a":1}', ['content-type' => ['application/json']], 'W/"1"', 100, 200);

        $cache->set('crm:ContactsApi::find{id=42}', $entry, 60, ['crm_contact_{id}']);

        self::assertEquals($entry, $cache->get('crm:ContactsApi::find{id=42}'));
        self::assertNull($cache->get('crm:other'));
    }

    #[Test]
    public function flushingATagDropsOnlyEntriesCarryingIt(): void
    {
        $cache = new PoolResponseCache(new TagAwareAdapter(new ArrayAdapter()));
        $entry = new CacheEntry(200, '{}', [], null, 100, 200);
        $cache->set('one', $entry, 60, ['contact:42']);
        $cache->set('two', $entry, 60, ['contact:43']);

        $cache->flushTags(['contact:42']);

        self::assertNull($cache->get('one'));
        self::assertNotNull($cache->get('two'));
    }

    #[Test]
    public function stateStoreRoundTripsAndDeletes(): void
    {
        $store = new PoolStateStore(new ArrayAdapter());

        self::assertNull($store->get('breaker:crm'));

        $store->set('breaker:crm', ['failures' => 3], 60);
        self::assertSame(['failures' => 3], $store->get('breaker:crm'));

        $store->delete('breaker:crm');
        self::assertNull($store->get('breaker:crm'));
    }

    #[Test]
    public function keysStartWithALetterSoThePoolNeverCastsThemToNumbers(): void
    {
        self::assertMatchesRegularExpression('/^o[0-9a-f]{32}$/', PoolKey::key('701e66'));
    }
}
