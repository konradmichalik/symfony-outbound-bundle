<?php

declare(strict_types=1);

namespace KonradMichalik\OutboundBundle\Tests\Unit\Transport;

use KonradMichalik\Outbound\Transport\{Call, TransportOptions};
use KonradMichalik\Outbound\Http\RequestSpec;
use KonradMichalik\OutboundBundle\Transport\TransportFactory;
use PHPUnit\Framework\Attributes\{DataProvider, Test};
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

final class TransportFactoryTest extends TestCase
{
    /**
     * @return iterable<string, array{string|null}>
     */
    public static function proxies(): iterable
    {
        yield 'without proxy' => [null];
        yield 'with a trusted proxy' => ['http://93.184.216.34:3128'];
    }

    #[Test]
    #[DataProvider('proxies')]
    public function theInjectedClientKeepsThePrivateNetworkBlock(?string $proxy): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('secret'));
        $transport = TransportFactory::create($client, $proxy, null);

        $this->expectException(TransportExceptionInterface::class);
        $transport->request($this->call('http://127.0.0.1/admin', false))->getContent();
    }

    #[Test]
    public function aConnectionMayOptOutOfTheBlockForIntranetApis(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('ok'));
        $transport = TransportFactory::create($client, null, null);

        self::assertSame('ok', $transport->request($this->call('http://127.0.0.1/', true))->getContent());
    }

    #[Test]
    public function proxyOptionsReachTheClient(): void
    {
        $seen = null;
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen): MockResponse {
            $seen = $options['proxy'] ?? null;

            return new MockResponse('ok', ['primary_ip' => '93.184.216.34']);
        });

        TransportFactory::create($client, 'http://93.184.216.34:3128', 'localhost')
            ->request($this->call('https://93.184.216.34/', false))->getContent();

        self::assertSame('http://93.184.216.34:3128', $seen);
    }

    private function call(string $url, bool $allowPrivateNetwork): Call
    {
        return new Call('Api::call', [], new RequestSpec('GET', $url), new TransportOptions(5.0, 1024, true, $allowPrivateNetwork));
    }
}
