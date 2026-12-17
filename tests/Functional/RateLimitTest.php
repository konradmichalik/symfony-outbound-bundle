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

namespace KonradMichalik\OutboundBundle\Tests\Functional;

use KonradMichalik\Outbound\Exception\ApiRateLimited;
use KonradMichalik\Outbound\Testing\OutboundTestTrait;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\LimitedApi;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Kernel;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\{Request, RequestStack};

use function uniqid;

final class RateLimitTest extends KernelTestCase
{
    use OutboundTestTrait;

    #[Test]
    public function twoIndependentKernelsShareTheLocalRateLimitThroughTheStatePool(): void
    {
        $cacheId = uniqid('ratelimit', true);
        $first = self::bootKernel(['cacheId' => $cacheId, 'debug' => true]);
        $firstContainer = $first->getContainer()::class;
        $this->mockEndpoint(LimitedApi::class, 'ping')->respondWithJson('pong');
        $response = self::callPing();

        $second = self::bootKernel(['cacheId' => $cacheId, 'debug' => false]);
        try {
            self::assertNotSame($firstContainer, $second->getContainer()::class);
            $this->expectException(ApiRateLimited::class);
            self::callPing();
        } finally {
            (new Filesystem())->remove($second->getCacheDir());
        }
        self::assertSame('pong', $response);
    }

    /**
     * @param array{outbound?: array<string, mixed>, cacheId?: string, debug?: bool} $options
     */
    protected static function createKernel(array $options = []): Kernel
    {
        return new Kernel('test', $options['debug'] ?? true, $options['outbound'] ?? [], $options['cacheId'] ?? '');
    }

    // A main request makes the guard throw instead of sleeping until the window frees up.
    private static function callPing(): string
    {
        $requests = self::getContainer()->get(RequestStack::class);
        $api = self::getContainer()->get(LimitedApi::class);
        self::assertInstanceOf(RequestStack::class, $requests);
        self::assertInstanceOf(LimitedApi::class, $api);
        $requests->push(Request::create('/'));

        return $api->ping();
    }
}
