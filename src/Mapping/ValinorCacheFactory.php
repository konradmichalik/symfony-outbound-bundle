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

namespace KonradMichalik\OutboundBundle\Mapping;

use CuyZ\Valinor\Cache\{Cache, FileSystemCache, FileWatchingCache};

/**
 * ValinorCacheFactory.
 *
 * Valinor's compiled type definitions. In debug mode the cache watches the DTO files,
 * so an edited DTO takes effect without clearing the cache.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class ValinorCacheFactory
{
    /**
     * @return Cache<mixed>
     */
    public static function create(string $directory, bool $debug): Cache
    {
        $cache = new FileSystemCache($directory);

        return $debug ? new FileWatchingCache($cache) : $cache;
    }
}
