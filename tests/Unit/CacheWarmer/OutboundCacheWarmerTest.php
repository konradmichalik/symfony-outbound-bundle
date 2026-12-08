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

namespace KonradMichalik\OutboundBundle\Tests\Unit\CacheWarmer;

use KonradMichalik\Outbound\Metadata\Registry;
use KonradMichalik\Outbound\Proxy\{FileProxyStore, ProxyGenerator};
use KonradMichalik\OutboundBundle\CacheWarmer\OutboundCacheWarmer;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\ContactsApi;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

use function glob;
use function sys_get_temp_dir;
use function uniqid;

final class OutboundCacheWarmerTest extends TestCase
{
    #[Test]
    public function writesTheProxyOfEveryRegisteredInterfaceIntoAnEmptyStore(): void
    {
        $directory = sys_get_temp_dir().'/'.uniqid('outbound-warmer-', true);
        $warmer = new OutboundCacheWarmer(Registry::build([ContactsApi::class]), new FileProxyStore($directory), new ProxyGenerator());

        self::assertFalse($warmer->isOptional());
        self::assertSame([], glob($directory.'/*.php') ?: []);

        $warmer->warmUp($directory);

        self::assertCount(1, glob($directory.'/OutboundProxy_ContactsApi_*.php') ?: []);
        (new Filesystem())->remove($directory);
    }
}
