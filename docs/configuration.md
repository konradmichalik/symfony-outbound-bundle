# Configuration

All options live under `outbound` in `config/packages/outbound.yaml`. Every option is optional.

| Option | Type | Default | Effect |
| --- | --- | --- | --- |
| [`settings`](#settings) | map of string to value | `{}` | Values for `Setting()` and `Secret()` |
| [`runtime`](#runtime) | map | php-outbound defaults | Timeouts, request budget, response size limit |
| [`http_client`](#http_client) | service id | `null` | Client for outbound calls instead of the bundle's own |
| [`proxy`](#proxy) | URL | `null` | Trusted proxy for the client |
| [`no_proxy`](#no_proxy) | comma separated hosts | `null` | Hosts that bypass `proxy` |
| [`discover`](#discover) | list of directories | `[]` | Extra directories with API interfaces |
| [`cache.pool`](#cachepool) | service id of a tag aware pool | `cache.outbound` | Pool for cached responses |
| [`cache.state_pool`](#cachestate_pool) | service id of a pool | `cache.outbound_state` | Pool for breaker, rate limit and token state |
| [`lock_factory`](#lock_factory) | service id | `lock.factory` | Lock factory for cache refreshes |
| [`scope_resolver`](#scope_resolver) | service id | `null` | `ScopeResolver` for multi-tenant applications |

## `settings`

```yaml
outbound:
    settings:
        crm.baseUri: '%env(CRM_BASE_URI)%'
        crm.token: 'env:CRM_TOKEN'
```

<details>
<summary>The API declaration these settings belong to</summary>

```php
use KonradMichalik\Outbound\Attribute\{Auth, Cache, Connection, Get, OnStatus, Resource, Retry};
use KonradMichalik\Outbound\Value\{Secret, Setting};

#[Connection(baseUri: new Setting('crm.baseUri'), allowedHosts: ['crm.example.com'])]
#[Auth\Bearer(token: new Secret('crm.token', prefix: 'CRM_'))]
#[Retry(maxRetries: 2)]
interface CrmApi {}

#[Resource('/contacts')]
interface ContactsApi extends CrmApi
{
    #[Get('/{id}')]
    #[Cache(ttl: 600, tags: ['crm_contact_{id}'], staleOnError: 3600)]
    #[OnStatus(404, returns: null)]
    public function find(int $id): ?ContactDto;
}
```

</details>

A `Setting()` takes any value, here a Symfony env placeholder. Each value is resolved when it is read, so a missing env variable only breaks the calls that need it.

`Secret()` values are not held in the configuration: the setting names an environment variable as `env:NAME`, so the token itself never enters the container. The name has to start with the prefix of the `Secret`, here `CRM_`, so a setting cannot point the token at `DATABASE_URL` or another API's key. php-outbound reads the variable from `getenv()` or `$_ENV`, not from `$_SERVER`. Symfony's Dotenv fills `$_ENV`, so variables from `.env` files work. A plain value is rejected, and so is a name of request data such as `HTTP_*`, `PHP_AUTH_*` or `QUERY_STRING`. The Symfony secrets vault is not read directly. Export a vault value to the environment for the process.

## `runtime`

```yaml
outbound:
    runtime:
        webTimeout: 2.0
        webBudget: 5.0
        maxResponseBytes: 1048576
```

Timeouts and the request budget in seconds, and the response size limit. Unset keys keep the php-outbound default, values must be positive.

| Key | Type | php-outbound default |
| --- | --- | --- |
| `webTimeout` | float | `3.0` |
| `cliTimeout` | float | `30.0` |
| `webBudget` | float | `8.0` |
| `webRetryAfterCap` | float | `1.0` |
| `cliRetryAfterCap` | float | `60.0` |
| `maxResponseBytes` | integer | `5242880` |

## `http_client`

```yaml
outbound:
    http_client: outbound_plain.client
```

By default the bundle uses a client of its own. Default options of the app client (`base_uri`, headers, auth) and its logger, which writes full URLs including query API keys, never reach third party APIs. The profiler still traces it. Set an id only for a client without such defaults.

## `proxy`

```yaml
outbound:
    proxy: 'http://10.0.0.5:3128'
```

Trusted proxy, applied to the client. The private network block lets its address through, so this is the place for a proxy on a private address. The block only checks the application's own DNS lookup, so the proxy has to block private target addresses itself.

## `no_proxy`

```yaml
outbound:
    no_proxy: 'localhost,crm.internal'
```

Hosts that bypass `proxy`. An unset value keeps the `no_proxy` environment variable.

## `discover`

```yaml
outbound:
    discover:
        - '%kernel.project_dir%/packages/crm/src/Api'
```

Directories with API interfaces outside the resource scan of `config/services.yaml`. Parameters are resolved.

## `cache.pool`

```yaml
outbound:
    cache:
        pool: cache.outbound_redis
```

Pool for cached responses. The bundle defines `cache.outbound` on top of `cache.app` with tags enabled.

## `cache.state_pool`

```yaml
outbound:
    cache:
        state_pool: cache.outbound_redis_state
```

Breaker, rate limit and token state. The bundle defines `cache.outbound_state` on top of `cache.app`. It also holds fetched OAuth tokens unencrypted, so use a pool with `SodiumMarshaller` when that matters. On several servers this pool has to be shared, see [Deployment](usage/deployment.md).

## `lock_factory`

```yaml
outbound:
    lock_factory: lock.outbound.factory
```

Lock factory for cache refreshes. A lock lives for `cliTimeout + cliRetryAfterCap`, so a crashed holder frees it after that time.

## `scope_resolver`

```yaml
outbound:
    scope_resolver: App\Outbound\SiteScopeResolver
```

A `ScopeResolver` for multi-tenant applications. See [Multi-tenant applications](usage/multi-tenant.md).

## See also

- [Multi-tenant applications](usage/multi-tenant.md): settings, cache and state per site
- [Deployment](usage/deployment.md): cache warmer and several servers
