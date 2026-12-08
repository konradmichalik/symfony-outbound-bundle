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

Interfaces under the default `App\` resource scan of `config/services.yaml` are registered automatically. Others are added with the `discover` option or `OutboundServices::discover()`.

`Secret()` values are not held in the configuration: the setting names an environment variable as `env:NAME`, which php-outbound reads from `$_ENV`, `$_SERVER` or `getenv()`. The Symfony secrets vault is not read directly. Export a vault value to the environment for the process, or ask for a resolver seam in php-outbound.

## Configuration

| Option | Default | Purpose |
|---|---|---|
| `settings` | `{}` | Values for `Setting()` and `Secret()`. Each is resolved when read, so a missing env variable only breaks the calls that need it |
| `runtime` | `{}` | php-outbound timeouts and budget in seconds: `webTimeout`, `cliTimeout`, `webBudget`, `webRetryAfterCap`, `cliRetryAfterCap`, and `maxResponseBytes`. Unset keys keep the php-outbound default, values must be positive numbers |
| `http_client` | `null` | Service id of the HTTP client. By default the bundle uses a client of its own: default options of the app client (`base_uri`, headers, auth) and its logger, which writes full URLs including query API keys, never reach third party APIs. The profiler still traces it. Set an id only for a client without such defaults |
| `proxy`, `no_proxy` | `null` | Trusted proxy, applied to the client. Needed when the configured client uses a proxy on a private address |
| `discover` | `[]` | Directories with API interfaces outside the resource scan |
| `cache.pool` | `cache.outbound` | Tag aware pool for responses |
| `cache.state_pool` | `cache.outbound_state` | Breaker, rate limit and token state |
| `lock_factory` | `lock.factory` | Lock factory for cache refreshes. A lock lives for `cliTimeout + cliRetryAfterCap` |
| `scope_resolver` | `null` | Service id of a `ScopeResolver`, see below |

Both pools default to `cache.app`. The state pool also holds fetched OAuth tokens unencrypted, so use a pool with `SodiumMarshaller` when that matters. A configured `proxy` is only checked by the application's own DNS lookup for the private network block, so the proxy has to block private target addresses itself.

On several servers use a shared adapter such as Redis for `cache.outbound_state` and a lock store that spans servers, otherwise breaker, rate limits and locks are per server. The default `flock` store only coordinates one server.

## Multi-tenant applications

Implement `KonradMichalik\OutboundBundle\Context\ScopeResolver`, register it as a service and set `outbound.scope_resolver` to its id. Each request then gets its own scope and settings, and `outbound:call --scope=...` or `RequestStackContext::runInScope()` select a scope outside a request. Without a resolver `runInScope()` throws instead of silently using the global settings.

A request without a scope (the resolver returns `null`) uses `outbound.settings`, and its cached responses and state share the scope-less keys. Return a scope for every host the application serves, or fail in the resolver.

Secret references (`env:NAME`) can name any environment variable. Never let tenants edit them.

## Deployment

A cache warmer generates the proxies into `%kernel.build_dir%/outbound`, so a read-only file system works. It does not build the HTTP client, so a build without the runtime's environment variables works. Warm as the user that runs PHP: php-outbound refuses to load proxies from a directory another user owns. Valinor's compiled types are written to `%kernel.cache_dir%/outbound/valinor` on first use.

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
