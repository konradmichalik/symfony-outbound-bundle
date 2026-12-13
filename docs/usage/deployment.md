[Docs](../README.md) › [Usage](../usage.md) › Deployment

# Deployment with the `outbound` cache warmer

```bash
APP_ENV=prod bin/console cache:warmup
```

## Proxies

A cache warmer generates the proxies of all API interfaces into `%kernel.build_dir%/outbound`, so a read-only file system works at runtime. It does not build the HTTP client, so a build without the runtime's environment variables works.

Warm as the user that runs PHP: php-outbound refuses to load proxies from a directory another user owns.

Valinor's compiled types are written to `%kernel.cache_dir%/outbound/valinor` on first use, so that directory has to stay writable.

## Several servers

By default both pools sit on `cache.app` and locks use the `flock` store. On several servers breaker, rate limits and cache locks are then per server. Use a shared adapter such as Redis for the state pool and a lock store that spans servers:

```yaml
# config/packages/cache.yaml
framework:
    cache:
        pools:
            cache.outbound_redis_state:
                adapter: cache.adapter.redis

# config/packages/lock.yaml
framework:
    lock:
        outbound: '%env(REDIS_DSN)%'

# config/packages/outbound.yaml
outbound:
    cache:
        state_pool: cache.outbound_redis_state
    lock_factory: lock.outbound.factory
```

## Workers

In worker runtimes such as FrankenPHP or RoadRunner, `kernel.reset` clears the remembered scope of the request context and starts the request budget over between requests.

## See also

- [Configuration](../configuration.md#cachestate_pool): pools and lock factory
