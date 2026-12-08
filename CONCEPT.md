# Concept: Symfony bundle for Outbound

Status: phases 1 and 2 implemented, December 2026. Revised after review and implementation. Checked against php-outbound 0.4.0 and typo3-outbound `4a2fcde`; the `CallObserver` seam needs the next php-outbound release. Line references to the core point to 0.4.0 where they were rechecked, older ones to 0.2.0.

## Goal

Make php-outbound usable in a Symfony application with one `composer require` and no manual service wiring. API interfaces in `src/` are found automatically, injected by type and behave as they do in TYPO3: shared cache and state, settings and secrets from configuration, console commands, mocks in tests.

The bundle only wires the core to Symfony components. It adds no HTTP features of its own. Everything that is not Symfony specific belongs in php-outbound.

## Non-goals

- No features that the TYPO3 integration lacks, except where Symfony offers them for free (profiler, secrets vault)
- No Laravel or other framework support in the same package
- No Flex recipe in the first version
- No API Platform or Messenger integration

## Package

| | |
|---|---|
| Name | `konradmichalik/symfony-outbound-bundle` |
| Namespace | `KonradMichalik\OutboundBundle\` |
| Type | `symfony-bundle` |
| License | MIT, same as the core (the TYPO3 integration stays GPL) |
| PHP | `^8.2` |
| Symfony | `^7.4 \|\| ^8.1` (PHP `^8.4` with Symfony 8), the same range as php-outbound 0.4 |
| Requires | `php-outbound`, `symfony/framework-bundle`, `symfony/cache`, `symfony/lock` (the core requires none of the last two) |

Separate repository, like `cuyz/valinor-bundle` for Valinor. The core keeps its rule that nothing in it depends on a framework.

## Usage

```php
// config/bundles.php
return [
    KonradMichalik\OutboundBundle\OutboundBundle::class => ['all' => true],
];
```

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

    #[Route('/contacts/{id}')]
    public function show(int $id): Response
    {
        $contact = $this->contacts->find($id);
        // ...
    }
}
```

No registration of the interface. The default `App\` resource scan in `config/services.yaml` already loads interfaces from `src/`, and `OutboundCompilerPass` registers every interface with `#[Connection]` or `#[Resource]` it finds there (`OutboundCompilerPass.php:59-72`). The bundle adds the pass in `build()`. Interfaces outside the scan are added with `OutboundServices::discover()` or the `discover` option below.

## Mapping of the core seams

| Core seam | TYPO3 integration | Bundle |
|---|---|---|
| `Transport` | `SymfonyTransportFactory` | `SymfonyTransport` on the configured client service (see Transport) |
| `ResponseCache`, `CacheInvalidator` | `CacheResponseCache`, `CacheManagerInvalidator` on TYPO3 caching framework | Adapter on a tag aware pool `cache.outbound` |
| `StateStore` | `CacheStateStore` | Adapter on pool `cache.outbound_state` |
| Rate limiter storage | own `RateLimiterStorage` | Symfony `CacheStorage` on `cache.outbound_state`, no own class |
| `CacheLock` | `LockFactoryCacheLock` | Adapter on `symfony/lock` `LockFactory` |
| `ProxyStore` | `PhpCacheProxyStore` | Files in `%kernel.build_dir%/outbound`, written by a cache warmer |
| `CacheTagReporter` | `PageCacheTagReporter` | `NullCacheTagReporter` by default, see HTTP cache |
| `CallContext`, `ScopeRunner` | `RequestContext` + middleware | `RequestStack` based context, no listener needed |
| `ExecutionContext` | `Typo3ExecutionContext` | `KernelExecutionContext`: a main request means web, `kernel.debug` for `isDevelopment()`, see Long-running processes |
| Settings | site settings | `outbound.settings` in bundle configuration, resolved lazily per key |
| Valinor cache | `ValinorCacheFactory` | Directory in `%kernel.cache_dir%/outbound/valinor`, written on first use |
| Commands | tags in `Services.yaml` | `console.command` tags with name and description, as in TYPO3. The core commands carry no `#[AsCommand]`, so both integrations repeat the names; adding the attribute in the core would remove that |

### Transport

The bundle builds the transport with `SymfonyTransport::fromClient()` on a client of its own (`HttpClient::create()`, tagged `http_client.client`), or on the service named in `outbound.http_client`. No extra decoration is needed for the private network block: `SymfonyTransport::request()` wraps whatever client it gets in `NoPrivateNetworkHttpClient` per call, unless the connection opts out (`SymfonyTransport.php:92` in 0.4.0). `fromClient()` applies proxy and no_proxy and adds `ProxyAddressClient` for a trusted proxy.

Consequences:

- The tag `http_client.client` lets `HttpClientPass` trace the bundle client, so calls appear in the HttpClient panel of the profiler without the app client.
- Option `outbound.proxy` and `outbound.no_proxy` are applied with `withOptions()` and, for a proxy, wrapped in `ProxyAddressClient`. This is required when the framework client uses a proxy on a private address, otherwise the private network block rejects every call.
- The app client brings its own defaults (`base_uri`, default headers, auth options) and a logger that writes full URLs, query API keys included. Using the bundle client by default keeps both away from third party APIs. An app client is used only when configured.
- `SymfonyTransport` stays `@internal`. The bundle only calls `SymfonyTransport::fromClient()`, which php-outbound 0.4 marks `@api`.
- The injected client keeps the security parity test: a call to a private address must be blocked with the bundle's client.

### Context: scope, settings, language

- Settings: `Setting('crm.baseUri')` resolves from `outbound.settings`, values may come from `%env()%`.
- Secrets: `Secret('crm.token')` also resolves from `outbound.settings`, but php-outbound requires the value to be a reference `env:NAME` (`ValueResolver.php:86-91`) and reads the variable from `$_ENV`, `$_SERVER` or `getenv()`. A `%env()%` value or the Symfony secrets vault is therefore not usable for secrets. Vault support needs a resolver seam in the core.
- Env placeholders are resolved lazily. A single array argument would resolve every variable when the context is built, so a missing `CRM_TOKEN` would break calls to unrelated APIs. The context receives a `ServiceLocator` or one closure per key and resolves a value on first use.
- Language: locale of the main request from `RequestStack`, `null` in CLI.
- Scope: `null` by default. Multi-tenant applications register a service implementing `ScopeResolver`, which returns scope and settings per request. This replaces TYPO3's site based scope.
- `ScopeRunner` for `outbound:call --scope=...` uses the same resolver.
- A scope the resolver returns is kept for the rest of the request, because settings are read several times per call and resolvers often query a database. A `null` scope is asked again, since a listener may identify the tenant later.

### Long-running processes

Implemented: `RequestStackContext` implements `ResetInterface`, which autoconfiguration tags with `kernel.reset`. Since php-outbound 0.4 `RequestBudget` does the same (`RequestBudget.php:35`), covered by `BundleWiringTest`. `Flight` and `EtagMemory` are not container services (excluded in `config/services.php`), so the resetter does not reach them.

Before 0.4, `RequestBudget` kept `$startedAt` across requests: in a worker runtime (FrankenPHP worker, RoadRunner) the budget of one request carried into the next, and `SapiExecutionContext` reports such SAPIs as web.

- Stateful core services (`RequestBudget`, `EtagMemory`, `Flight`, the scope stack of the context) get the tag `kernel.reset`. Preferred: the core implements `Symfony\Contracts\Service\ResetInterface`, the bundle only tags.
- The bundle's `ExecutionContext` decides `isWeb()` from the request stack rather than from `PHP_SAPI` alone: a main request means web, none means CLI or worker.
- A functional test starts two requests in one kernel and asserts a fresh budget.

### Caches and state

```yaml
framework:
    cache:
        pools:
            cache.outbound:
                adapter: cache.app
                tags: true
            cache.outbound_state:
                adapter: cache.app
```

The state store writes through `Psr16Cache`, which saves without reading the item first. The core writes ETags and quotas on many calls, so this saves one backend round trip per write. The bundle prepends these pools with `prependExtension()`. Applications override the adapter, e.g. Redis for several servers.

Multi-server notes for the documentation and for `outbound:lint`:

- The state pool must be shared by all servers for breaker and rate limits to work across them.
- `lock.factory` uses `flock` by default, which only coordinates processes on one server. Several servers need a Redis or database lock store.
- `cache.app` defaults to the file system in the cache directory. `cache:clear` and a fresh cache directory per release reset breaker state and ETags.

### Proxies and Valinor cache at deploy time

A cache warmer (`isOptional(): false`) generates all proxies. Warming the Valinor cache is not part of the first version: it needs the DTO types of every endpoint, which the core does not expose. The registry is not part of this: `OutboundCompilerPass` already bakes it into the compiled container.

- Proxies are build artifacts and go to `%kernel.build_dir%/outbound`, so a read-only cache directory and separate build and cache directories work.
- The Valinor cache is written at runtime on first use, so it stays in `%kernel.cache_dir%/outbound/valinor`.
- `ProxyFactory` skips writing a proxy whose class a process has already loaded, so warm in a fresh process, which `cache:warmup` and `cache:clear` do.
- If a proxy is missing at runtime (development), the store generates it as today.

### HTTP cache

Symfony has no tag based page cache. The core reports tags and remaining lifetime through `CacheTagReporter`. The bundle offers two optional reporters:

1. Lifetime cap: a `kernel.response` listener lowers `s-maxage` and `max-age` of a cacheable response to the shortest lifetime of the outbound data it used.
2. FOSHttpCache: if `friendsofsymfony/http-cache-bundle` is installed, tags are added to the response and `outbound:cache:flush` also invalidates them in the proxy.

Both are off by default and belong in phase 3.

## Additions beyond wiring

1. **Profiler panel.** A `DataCollector` lists the outbound calls of the request with a toolbar item for count, failures and total time. Credentials and sensitive query keys are masked in the URL, other path and query values are shown as sent.
   Implemented: php-outbound gets `Observer\CallObserver`, called by `CacheLayer` with one `CallRecord` per finished call (fields documented in php-outbound `docs/plain-php`). `NullCallObserver` is the default. The bundle's `OutboundDataCollector` implements it and keeps its records in an object shared with the clone the profiler stores, so deferred calls read while the response is sent are included. `ProfilerPass` aliases the observer to the collector only when the `profiler` service exists and removes the collector otherwise, so no `profiler` option is needed. Breaker state and rate limit waits are not part of the record: an open breaker shows up as the error of the call, and mapping errors stay out of it.
2. **Cache warmer**, see above.
3. **Logging channel.** Implemented: the core services carry the `monolog.logger` tag with the channel `outbound` (`config/services.php`). `#[WithMonologChannel]` is not an option, because php-outbound stays framework free. Without MonologBundle the tag has no effect.
4. **Testing.** In the `test` environment the transport is decorated with `SwitchableTransport`, so `OutboundTestTrait` works in `KernelTestCase` and `WebTestCase` (the trait only needs `getContainer()`). The core already prepares this (`OutboundTestTrait.php`). Documented with an example.
5. **Health check.** `outbound:health` is already a command. No integration with a health bundle in the first version.

## Configuration reference

The implemented options are documented in the Configuration section of the [README](README.md).

Planned for later phases, not implemented: `http_cache.lifetime_cap` and `http_cache.fos_tags` (phase 3). The profiler needs no option, it follows `framework.profiler`.

The `runtime` values are typed config nodes (positive floats, `maxResponseBytes` a positive integer) and go to the core's `Settings::fromArray()`. Unset keys keep the core default.

## Structure

```
src/
  OutboundBundle.php                 # AbstractBundle: configure(), loadExtension(), prependExtension(), build()
  Cache/PoolResponseCache.php
  Cache/PoolStateStore.php
  Cache/PoolKey.php                  # PSR-6 safe keys and tags
  Cache/LockFactoryCacheLock.php
  Mapping/ValinorCacheFactory.php
  Cache/LifetimeCapReporter.php      # phase 3
  Context/RequestStackContext.php
  Context/SettingValue.php           # one service per setting, lazy env resolution
  Context/ScopeResolver.php          # stays in the bundle, see open question 2
  Context/KernelExecutionContext.php
  CacheWarmer/OutboundCacheWarmer.php
  Profiler/OutboundDataCollector.php
  Profiler/ProfilerPass.php
templates/Collector/outbound.html.twig
config/services.php
tests/
  Functional/App/                    # minimal kernel with Contacts interfaces
  Unit/
```

Estimated size of the first version: 300 to 400 lines of code without the profiler, comparable to the 764 lines of the TYPO3 integration, which also covers a middleware and the TYPO3 page cache. The lazy settings resolution and the reset handling add some lines, so the upper end is the realistic one.

## Tests

Done:

- Functional tests with a minimal kernel (`Kernel` + `MicroKernelTrait`), mocked through `MockTransport`: injection from the resource scan, `discover`, base URI and secret, lazy env placeholders, scope resolver, commands, pools, invalid configuration
- Warmer: unit test against an empty store, and a boot with an unset env variable in `proxy`
- Security parity: a call to a private address through the bundle's client is blocked, with and without a proxy
- CI matrix: PHP 8.2 to 8.5, lowest and highest dependencies
- Profiler: a request through `KernelBrowser` with the WebProfilerBundle, the collected call, the rendered panel without the token, and `NullCallObserver` without the profiler

Open:

- None. The reset test and Symfony 8 (on the PHP 8.4 and 8.5 highest jobs) came with php-outbound 0.4

## Follow-ups in php-outbound found by the review

Released in php-outbound 0.4.0 (PR #17) and used by the bundle:

- `SymfonyTransport::fromClient(HttpClientInterface, ?string $proxy, ?string $noProxy)`, used by `create()`. Replaced the bundle's `TransportFactory`
- A `Secret` reference to request data is rejected (`HTTP_*`, `REDIRECT_*`, `PHP_AUTH_*`, `SSL_CLIENT_*`, `QUERY_STRING`, `REQUEST_URI` and similar): CGI and PHP put these into `$_SERVER`
- Breaker, rate limiter and quota state are kept per scope when the base URI, default headers or credentials (including the `TokenLogin` body) come from a setting or secret
- `RequestBudget` implements `ResetInterface`, so autoconfiguration resets it between requests of a worker

A bundle test comparing the `runtime` nodes with the core uses `get_object_vars(new Settings())`, no constant is needed.

Checked and not changed:

- `CircuitBreaker`, `TokenProvider` and `RateLimitGuard` keep per-process memos, but `guard()` reads the breaker state on every call and the other two expire or recheck, so a worker sees no stale state
- Cache tags stay unscoped. Tag names such as `crm_contact_{id}` are public: TYPO3 attaches them to the page cache and projects flush them by name. A scope suffix would break that for a low risk of over-invalidation
- An allowlist for `env:` names and a secret resolver seam for the Symfony vault need a design decision first. Without the allowlist, a settings editor can still name any server variable such as `env:APP_SECRET`
- State per scope splits the local rate limit even when all scopes share one account. Keying state by the resolved principal, as `TokenProvider::key()` does, would fix that but changes `stateScope()`

## Phases

| Phase | Scope | Depends on |
|---|---|---|
| 0 | Core: Symfony 8 constraints, `SymfonyTransport::fromClient()`, `ResetInterface` on the request budget. Done in php-outbound 0.4.0; `ScopeResolver` stays in the bundle (open question 2) | php-outbound |
| 1 | Bundle MVP: wiring, configuration, context, caches, commands, test integration, cache warmer. Done, runs against php-outbound 0.4.0 | none |
| 2 | Profiler panel. Done, needs the `CallObserver` release of php-outbound | `CallObserver` in the core |
| 3 | HTTP cache reporters, contrib Flex recipe | demand |

## Risks

- **No own consumer.** Without a real Symfony project the bundle is tested only against demo kernels. Configuration and defaults may miss real needs.
- **Maintenance.** A third repository with its own release cycle and a Symfony version matrix. Every change in a core seam affects two integrations.
- **Client defaults.** An app client configured in `outbound.http_client` can carry `base_uri`, headers or credentials that leak to third party hosts. The default avoids it, the documentation warns about the option.
- **Proxy and private network.** A framework client with a proxy on a private address makes every call fail until `outbound.proxy` is set. The documentation and a clear error message cover it.
- **Multi-server state.** Defaults use the app cache and the `flock` lock. On several servers without shared pool and lock store, breaker, rate limits and cache locks are per server. Documentation and `outbound:lint` point this out.
- **Worker runtimes.** Stateful core services without reset leak between requests. Covered by `kernel.reset` and the reset test.

## Open questions

1. Decided: the bundle uses a client of its own, traced by the profiler through the `http_client.client` tag. The app client is opt-in.
2. Decided: `ScopeResolver` stays in the bundle. Its signature takes a Symfony `Request`, and TYPO3 derives the scope from the site, so a core interface would need a framework-neutral signature with the bundle as its only user.
3. Settings only in bundle configuration, or also resolving container parameters directly?
4. Decided: the package is `konradmichalik/symfony-outbound-bundle`, the same as the repository. `konradmichalik/outbound-bundle` (0.1.0) is abandoned on Packagist.
5. Decided: the `CallObserver` seam is in the core now. The TYPO3 Admin Panel module can use it later.

## Decision criterion

Phases 1 and 2 are implemented and tested against demo kernels only. Before a release they need a real Symfony project, see the risk of having no own consumer.
