# Outbound bundle

Symfony bundle for [php-outbound](https://github.com/konradmichalik/php-outbound): API interfaces with `#[Connection]` or `#[Resource]` become autowirable services, with cache, state, locks and settings taken from the application. Concept and open decisions: [CONCEPT.md](CONCEPT.md).

## Install

```bash
composer require konradmichalik/outbound-bundle
```

```php
// config/bundles.php
return [
    KonradMichalik\OutboundBundle\OutboundBundle::class => ['all' => true],
];
```

## Use

```yaml
# config/packages/outbound.yaml
outbound:
    settings:
        crm.baseUri: '%env(CRM_BASE_URI)%'
        crm.token: 'env:CRM_TOKEN'
```

```php
final readonly class ContactController
{
    public function __construct(private ContactsApi $contacts) {}
}
```

Interfaces under the `App\` resource scan are registered automatically. Others are added with the `discover` option or `OutboundServices::discover()`.

`Secret()` values are not held in the configuration: the setting names an environment variable as `env:NAME`, which php-outbound reads from `$_ENV`, `$_SERVER` or `getenv()`. The Symfony secrets vault is not read directly. Export a vault value to the environment for the process, or ask for a resolver seam in php-outbound.

## Configuration

| Option | Default | Purpose |
|---|---|---|
| `settings` | `{}` | Values for `Setting()` and `Secret()`. Each is resolved when read, so a missing env variable only breaks the calls that need it |
| `runtime` | `{}` | php-outbound timeouts and budget: `webTimeout`, `cliTimeout`, `webBudget`, `webRetryAfterCap`, `cliRetryAfterCap`, `maxResponseBytes` |
| `http_client` | `http_client` | Service id of the HTTP client. The app client brings its own default options (`base_uri`, headers, auth), which would reach third party hosts. Point this at a client without them |
| `proxy`, `no_proxy` | `null` | Trusted proxy, applied to the client. Needed when the framework client uses a proxy on a private address |
| `discover` | `[]` | Directories with API interfaces outside the resource scan |
| `cache.pool` | `cache.outbound` | Tag aware pool for responses |
| `cache.state_pool` | `cache.outbound_state` | Breaker, rate limit and token state |
| `lock_factory` | `lock.factory` | Lock factory for cache refreshes |

Both pools default to `cache.app`. On several servers use a shared adapter such as Redis for `cache.outbound_state` and a lock store that spans servers, otherwise breaker, rate limits and locks are per server. The default `flock` store only coordinates one server.

## Multi-tenant applications

Implement `KonradMichalik\OutboundBundle\Context\ScopeResolver` to give each request its own scope and settings. `RequestStackContext::runInScope()` selects a scope outside a request.

## Deployment

A cache warmer generates the proxies into `%kernel.build_dir%/outbound`, so a read-only file system works. Valinor's compiled types are written to `%kernel.cache_dir%/outbound/valinor` on first use.

## Testing

In the `test` environment the transport is decorated with `SwitchableTransport`, so `OutboundTestTrait` from php-outbound works in `KernelTestCase` and `WebTestCase`.

```php
final class ContactControllerTest extends KernelTestCase
{
    use OutboundTestTrait;

    public function testShow(): void
    {
        self::bootKernel();
        $this->mockEndpoint(ContactsApi::class, 'find', ['id' => 42])->respondWithJson(['id' => 42, 'name' => 'Ada']);
        // ...
    }
}
```

## License

MIT, see [LICENSE](LICENSE).
