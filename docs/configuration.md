# Bundle configuration `outbound`

```yaml
# config/packages/outbound.yaml
outbound:
    settings: {}
    runtime: {}
    http_client: null
    proxy: null
    no_proxy: null
    discover: []
    cache:
        pool: cache.outbound
        state_pool: cache.outbound_state
    lock_factory: lock.factory
    scope_resolver: null
```

Every option is optional. Each entry below opens with its key (📝), type (🎨) and default (🐝).

## `settings`

📝 `settings` · 🎨 map of string to scalar · 🐝 `{}`

Values for `Setting()` and `Secret()` in API declarations. Each value is resolved when it is read, so a missing env variable only breaks the calls that need it.

```yaml
outbound:
    settings:
        crm.baseUri: '%env(CRM_BASE_URI)%'
        crm.token: 'env:CRM_TOKEN'
```

`Secret()` values are not held in the configuration: the setting names an environment variable as `env:NAME`, which php-outbound reads from `$_ENV`, `$_SERVER` or `getenv()`. A plain value is rejected, and so is a name of request data such as `HTTP_*`, `PHP_AUTH_*` or `QUERY_STRING`. The Symfony secrets vault is not read directly. Export a vault value to the environment for the process.

## `runtime`

📝 `runtime` · 🎨 map · 🐝 php-outbound defaults

Timeouts and the request budget in seconds, and the response size limit. Unset keys keep the php-outbound default, values must be positive.

| Key | Type | php-outbound default |
|---|---|---|
| `webTimeout` | float | `3.0` |
| `cliTimeout` | float | `30.0` |
| `webBudget` | float | `8.0` |
| `webRetryAfterCap` | float | `1.0` |
| `cliRetryAfterCap` | float | `60.0` |
| `maxResponseBytes` | integer | `5242880` |

```yaml
outbound:
    runtime:
        webTimeout: 2.0
        webBudget: 5.0
        maxResponseBytes: 1048576
```

## `http_client`

📝 `http_client` · 🎨 service id · 🐝 `null`

By default the bundle uses a client of its own. Default options of the app client (`base_uri`, headers, auth) and its logger, which writes full URLs including query API keys, never reach third party APIs. The profiler still traces it. Set an id only for a client without such defaults.

```yaml
outbound:
    http_client: outbound_plain.client
```

## `proxy`

📝 `proxy` · 🎨 URL · 🐝 `null`

Trusted proxy, applied to the client. The private network block lets its address through, so this is the place for a proxy on a private address. The block only checks the application's own DNS lookup, so the proxy has to block private target addresses itself.

```yaml
outbound:
    proxy: 'http://10.0.0.5:3128'
```

## `no_proxy`

📝 `no_proxy` · 🎨 comma separated hosts · 🐝 `null`

Hosts that bypass `proxy`. An unset value keeps the `no_proxy` environment variable.

```yaml
outbound:
    no_proxy: 'localhost,crm.internal'
```

## `discover`

📝 `discover` · 🎨 list of directories · 🐝 `[]`

Directories with API interfaces outside the resource scan of `config/services.yaml`. Parameters are resolved.

```yaml
outbound:
    discover:
        - '%kernel.project_dir%/packages/crm/src/Api'
```

## `cache.pool`

📝 `cache.pool` · 🎨 service id of a tag aware pool · 🐝 `cache.outbound`

Pool for cached responses. The bundle defines `cache.outbound` on top of `cache.app` with tags enabled.

```yaml
outbound:
    cache:
        pool: cache.outbound_redis
```

## `cache.state_pool`

📝 `cache.state_pool` · 🎨 service id of a pool · 🐝 `cache.outbound_state`

Breaker, rate limit and token state. The bundle defines `cache.outbound_state` on top of `cache.app`. It also holds fetched OAuth tokens unencrypted, so use a pool with `SodiumMarshaller` when that matters. On several servers this pool has to be shared, see [Deployment](usage/deployment.md).

```yaml
outbound:
    cache:
        state_pool: cache.outbound_redis_state
```

## `lock_factory`

📝 `lock_factory` · 🎨 service id · 🐝 `lock.factory`

Lock factory for cache refreshes. A lock lives for `cliTimeout + cliRetryAfterCap`, so a crashed holder frees it after that time.

```yaml
outbound:
    lock_factory: lock.outbound.factory
```

## `scope_resolver`

📝 `scope_resolver` · 🎨 service id · 🐝 `null`

A `ScopeResolver` for multi-tenant applications. See [Multi-tenant applications](usage/multi-tenant.md).

```yaml
outbound:
    scope_resolver: App\Outbound\SiteScopeResolver
```

## See also

- [Multi-tenant applications](usage/multi-tenant.md): settings, cache and state per site
- [Deployment](usage/deployment.md): cache warmer and several servers
