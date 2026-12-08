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

use KonradMichalik\Outbound\Testing\OutboundTestTrait;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\{ContactDto, ContactsApi};
use KonradMichalik\OutboundBundle\Tests\Functional\App\Kernel;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ContactsApiTest extends KernelTestCase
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
    public function injectsTheApiFromTheResourceScanAndMapsTheMockedResponse(): void
    {
        self::bootKernel();
        $this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithJson(['id' => 42, 'name' => 'Ada']);

        $contact = self::getContainer()->get(ContactsApi::class)->find(42);

        self::assertEquals(new ContactDto(42, 'Ada'), $contact);
        $this->assertEndpointCalled(ContactsApi::class, 'find');
    }

    #[Test]
    public function resolvesBaseUriAndSecretFromTheBundleConfiguration(): void
    {
        self::bootKernel();
        $this->mockEndpoint(ContactsApi::class, 'find')->respondWithJson(['id' => 1, 'name' => 'Ada']);

        self::getContainer()->get(ContactsApi::class)->find(1);

        $call = $this->outboundTransport()->calls(ContactsApi::class, 'find')[0];
        self::assertSame('https://crm.example.com/contacts/1', $call->request->url);
        self::assertSame('Bearer secret-token', $call->request->headers['Authorization'] ?? null);
    }

    #[Test]
    public function discoversInterfacesOutsideTheResourceScan(): void
    {
        self::bootKernel(['outbound' => ['discover' => [__DIR__.'/App/Api']]]);
        $this->mockEndpoint(ContactsApi::class, 'find')->respondWithJson(['id' => 1, 'name' => 'Ada']);

        self::assertInstanceOf(ContactsApi::class, self::getContainer()->get(ContactsApi::class));
    }

    protected static function createKernel(array $options = []): Kernel
    {
        return new Kernel('test', true, $options['outbound'] ?? [], $options['cacheId'] ?? '');
    }
}
