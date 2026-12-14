[Docs](../README.md) › [Usage](../usage.md) › Testing

# Testing with `OutboundTestTrait`

```php
use KonradMichalik\Outbound\Testing\OutboundTestTrait;

$this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithJson(['id' => 42, 'name' => 'Ada']);
```

In the `test` environment the bundle decorates the transport with `SwitchableTransport`. `OutboundTestTrait` from php-outbound swaps a mock into it, so a mocked endpoint sends no request and the code under test keeps its real API services.

## Kernel tests

```php
final class ContactSyncTest extends KernelTestCase
{
    use OutboundTestTrait;

    public function testSyncStoresTheContact(): void
    {
        self::bootKernel();
        $this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithJson(['id' => 42, 'name' => 'Ada']);

        self::getContainer()->get(ContactSync::class)->sync(42);

        // assertions on what the sync stored
    }
}
```

## Web tests

```php
final class ContactControllerTest extends WebTestCase
{
    use OutboundTestTrait;

    public function testShow(): void
    {
        $client = self::createClient();
        $this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithJson(['id' => 42, 'name' => 'Ada']);

        $client->request('GET', '/contacts/42');

        self::assertResponseIsSuccessful();
    }
}
```

The mock is set statically, so it covers every kernel the test boots.

## See also

- [Reference](../reference.md#outboundcall): `--dry-run` shows a request without a test
