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

namespace KonradMichalik\OutboundBundle\CacheWarmer;

use Closure;
use KonradMichalik\Outbound\Metadata\Registry;
use KonradMichalik\Outbound\Proxy\ProxyFactory;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * OutboundCacheWarmer.
 *
 * Generates the proxy of every API interface at deploy time, so nothing is written on the
 * first request and a read-only file system works. The registry is already part of the
 * compiled container.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class OutboundCacheWarmer implements CacheWarmerInterface
{
    /**
     * @param Closure(): ProxyFactory $proxies
     */
    public function __construct(
        private Registry $registry,
        private Closure $proxies,
    ) {}

    public function isOptional(): bool
    {
        return false;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $factory = ($this->proxies)();
        foreach ($this->registry->interfaces() as $interface) {
            $factory->create($interface);
        }

        return [];
    }
}
