[Docs](../README.md) › [Usage](../usage.md) › Multi-tenant applications

# Multi-tenant applications with `ScopeResolver`

```php
interface ScopeResolver
{
    public function resolveScope(Request $request): ?string;

    public function setting(string $scope, string $key): mixed;
}
```

A scope gives a site or tenant its own settings. Cached responses are keyed by URL and credentials, so scopes with different base URIs or accounts never share them. Fetched tokens are kept per scope. Breaker, rate limit and quota state are kept per scope when the base URI, default headers or credentials of a connection come from a setting or secret; otherwise all scopes of a connection share them. This also holds when every scope resolves to the same account, so with several scopes on one account the local `#[RateLimit]` allows the declared limit once per scope.

## Set up a resolver

1. Implement `KonradMichalik\OutboundBundle\Context\ScopeResolver`:

   ```php
   use KonradMichalik\OutboundBundle\Context\ScopeResolver;
   use Symfony\Component\HttpFoundation\Request;

   final readonly class SiteScopeResolver implements ScopeResolver
   {
       public function __construct(private SiteRepository $sites) {}

       public function resolveScope(Request $request): ?string
       {
           return $this->sites->findByHost($request->getHost())?->identifier;
       }

       public function setting(string $scope, string $key): mixed
       {
           return $this->sites->get($scope)->outboundSettings[$key] ?? null;
       }
   }
   ```

1. Register it as a service and set its id:

   ```yaml
   outbound:
       scope_resolver: App\Outbound\SiteScopeResolver
   ```

Each call then uses the scope of the main request. A resolved scope is kept for the rest of the request; a `null` is asked again, because a listener may identify the tenant later.

## Select a scope outside a request

In a command or a Messenger handler, run the calls inside `runInScope()`:

```php
public function __construct(private RequestStackContext $context, private ContactsApi $contacts) {}

public function __invoke(SyncContacts $message): void
{
    $this->context->runInScope($message->site, fn () => $this->contacts->find($message->contactId));
}
```

On the command line, `outbound:call --scope=site_a` does the same. Without a resolver `runInScope()` throws instead of silently using the global settings.

## Requests without a scope

A request for which the resolver returns `null` uses `outbound.settings`, and its cached responses and state share the scope-less keys. Return a scope for every host the application serves, or fail in the resolver.

## Secrets per tenant

A secret reference (`env:NAME`) can only name a variable that starts with the prefix of its `Secret`, so it cannot reach `DATABASE_URL` or another API's key. Tenants of the same API share that prefix and can still name each other's variable. Never let tenants edit them.

## See also

- [Configuration](../configuration.md#settings): the global settings a scope-less request uses
- [Reference](../reference.md#outboundcall): `--scope` on the command line
