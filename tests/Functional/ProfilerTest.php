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

use KonradMichalik\Outbound\Observer\{CallObserver, NullCallObserver};
use KonradMichalik\Outbound\Testing\OutboundTestTrait;
use KonradMichalik\OutboundBundle\Profiler\OutboundDataCollector;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\ContactsApi;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Kernel;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\{KernelBrowser, Test\WebTestCase};
use Symfony\Component\HttpKernel\Profiler\Profile;

final class ProfilerTest extends WebTestCase
{
    use OutboundTestTrait;

    protected function setUp(): void
    {
        $_SERVER['OUTBOUND_TEST_CRM_TOKEN'] = 'secret-token';
    }

    protected function tearDown(): void
    {
        unset($_SERVER['OUTBOUND_TEST_CRM_TOKEN']);
        parent::tearDown();
    }

    #[Test]
    public function theProfileListsTheCallsOfTheRequest(): void
    {
        $client = $this->profiledRequest();

        $profile = $client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);
        $collector = $profile->getCollector('outbound');
        self::assertInstanceOf(OutboundDataCollector::class, $collector);
        self::assertSame(1, $collector->getCallCount());
        self::assertSame(0, $collector->getErrorCount());
        $call = $collector->getCalls()[0];
        self::assertSame('ContactsApi::find', $call['endpoint']);
        self::assertSame('https://crm.example.com/contacts/42', $call['url']);
        self::assertSame(200, $call['status']);
        self::assertNull($call['cache']);
    }

    #[Test]
    public function thePanelShowsTheCalls(): void
    {
        $client = $this->profiledRequest();
        $token = $client->getResponse()->headers->get('X-Debug-Token');

        $client->request('GET', '/_profiler/'.$token.'?panel=outbound');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('https://crm.example.com/contacts/42', (string) $client->getResponse()->getContent());
        self::assertStringNotContainsString('secret-token', (string) $client->getResponse()->getContent());
    }

    #[Test]
    public function withoutTheProfilerCallsAreNotRecorded(): void
    {
        self::bootKernel();

        self::assertInstanceOf(NullCallObserver::class, self::getContainer()->get(CallObserver::class));
        self::assertFalse(self::getContainer()->has(OutboundDataCollector::class));
    }

    /**
     * @param array{profiler?: bool} $options
     */
    protected static function createKernel(array $options = []): Kernel
    {
        return new Kernel('test', true, profiler: $options['profiler'] ?? false);
    }

    private function profiledRequest(): KernelBrowser
    {
        $client = self::createClient(['profiler' => true]);
        $client->enableProfiler();
        $this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithJson(['id' => 42, 'name' => 'Ada']);

        $client->request('GET', '/contacts/42');
        self::assertResponseIsSuccessful();

        return $client;
    }
}
