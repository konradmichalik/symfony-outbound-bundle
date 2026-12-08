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

namespace KonradMichalik\OutboundBundle\CacheWarmer;

use KonradMichalik\Outbound\Metadata\Registry;
use KonradMichalik\Outbound\Proxy\{ProxyFactory, ProxyGenerator, ProxyStore};
use ReflectionClass;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * OutboundCacheWarmer.
 *
 * Generates the proxy of every API interface at deploy time, so nothing is written on the
 * first request and a read-only file system works. It only writes code and never builds the
 * runtime, so a build without the runtime's environment variables (proxy, cache DSN) works.
 * The registry is already part of the compiled container. Warm as the user that runs PHP:
 * php-outbound refuses to load proxies from a directory another user owns.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class OutboundCacheWarmer implements CacheWarmerInterface
{
    public function __construct(
        private Registry $registry,
        private ProxyStore $store,
        private ProxyGenerator $generator,
    ) {}

    public function isOptional(): bool
    {
        return false;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        foreach ($this->registry->interfaces() as $interface) {
            $reflection = new ReflectionClass($interface);
            $identifier = ProxyFactory::identifier($reflection);
            if (!$this->store->has($identifier)) {
                $this->store->save($identifier, $this->generator->generate($reflection, $identifier));
            }
        }

        return [];
    }
}
