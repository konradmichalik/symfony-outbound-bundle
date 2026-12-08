<div align="center">

![icon](icon.png)

# Symfony outbound bundle

</div>

[php-outbound](https://github.com/konradmichalik/php-outbound) turns API interfaces with `#[Connection]` or `#[Resource]` into typed HTTP clients, but on its own a Symfony application has to wire its cache, state store, locks, settings and HTTP client by hand. This bundle does that wiring once: API interfaces become autowirable services, and cache, state, locks and settings come from the application's own components.

## ✨ Features

- **Autowired API clients**: interfaces under the `App\` resource scan are registered as services, others via [`discover`](docs/configuration.md#discover)
- [**Lazy settings**](docs/configuration.md#settings): each `Setting()` and `Secret()` value is resolved when it is read, so a missing env variable only breaks the calls that need it
- [**Application caches and locks**](docs/configuration.md#cachepool): responses in a tag aware pool, breaker and rate limit state in a second pool, refresh locks from symfony/lock
- [**Own HTTP client**](docs/configuration.md#http_client): default options and the logger of the app client never reach third party APIs, the profiler still traces calls
- [**Multi-tenant scopes**](docs/multi-tenant.md): a `ScopeResolver` gives every request the settings of its site
- **Profiler panel**: when `framework.profiler` is enabled, the web profiler gets an Outbound panel with the calls of the request: URL, status, cache outcome, retries and duration, cache hits and failures included. Credentials are masked, other URL values are shown as sent
- **Own log channel**: with MonologBundle, php-outbound logs to the `outbound` channel, so its messages can be routed and filtered on their own
- [**Console commands**](docs/console-commands.md): debug, lint, call, health check, cache flush and code generation from php-outbound
- [**Deployment ready**](docs/deployment.md): a cache warmer generates the proxies, so a read-only file system works
- [**Test support**](docs/testing.md): `OutboundTestTrait` from php-outbound works in `KernelTestCase` and `WebTestCase`

## 🔥 Installation

### Requirements

- PHP 8.2, 8.3, 8.4 or 8.5
- Symfony 7.4 or 8.x from 8.1 (needs PHP 8.4+)

### Composer

```bash
composer require konradmichalik/symfony-outbound-bundle
```

Symfony Flex registers the bundle. Without Flex, add it to `config/bundles.php`:

```php
KonradMichalik\OutboundBundle\OutboundBundle::class => ['all' => true],
```

## 🚀 Quick start

Declare the API as an interface carrying `#[Connection]` and annotate a method with an HTTP verb:

```php
use KonradMichalik\Outbound\Attribute as Outbound;

#[Outbound\Connection(baseUri: 'https://api.weather.example.com')]
interface WeatherApi
{
    /** @return array{city: string, temperature: float} */
    #[Outbound\Get('/forecast/{city}')]
    public function forecast(string $city): array;
}
```

Inject the interface wherever you need it and call the method:

```php
final readonly class ForecastService
{
    public function __construct(private WeatherApi $weather) {}

    public function temperatureIn(string $city): float
    {
        return $this->weather->forecast($city)['temperature'];
    }
}
```

That's it: `temperatureIn('Dresden')` sends `GET https://api.weather.example.com/forecast/Dresden`, checks the JSON response against the declared shape and reads its `temperature`. For larger responses, return a DTO class instead of an array shape. Every interface with `#[Connection]` or `#[Resource]` that the `App\` resource of `config/services.yaml` covers becomes a service. To see the request without sending it:

```bash
bin/console outbound:call WeatherApi::forecast city=Dresden --dry-run
```

Everything else is opt-in on top of that. A larger API splits into resources, takes its base URI and secret from the bundle configuration, maps responses to DTOs, retries, caches and maps a 404 to `null`, all declared with attributes:

```php
use KonradMichalik\Outbound\Value\{Secret, Setting};

#[Outbound\Connection(baseUri: new Setting('crm.baseUri'), allowedHosts: ['crm.example.com'])]
#[Outbound\Auth\Bearer(token: new Secret('crm.token'))]
#[Outbound\Retry(maxRetries: 2)]
interface CrmApi {}

#[Outbound\Resource('/contacts')]
interface ContactsApi extends CrmApi
{
    #[Outbound\Get('/{id}')]
    #[Outbound\Cache(lifetime: 600, tags: ['crm_contact_{id}'], staleOnError: 3600)]
    #[Outbound\OnStatus(404, returns: null)]
    public function find(int $id): ?ContactDto;
}
```

```yaml
# config/packages/outbound.yaml
outbound:
    settings:
        crm.baseUri: '%env(CRM_BASE_URI)%'
        crm.token: 'env:CRM_TOKEN'
```

A `Setting()` takes any value, here a Symfony env placeholder. A `Secret()` only takes the name of an environment variable as `env:NAME`, so the token itself never enters the container. See the [php-outbound documentation](https://github.com/konradmichalik/php-outbound) for every attribute and the [configuration](docs/configuration.md) for every bundle option.

## 📚 Documentation

| Topic | What's inside |
|-------|---------------|
| [Configuration](docs/configuration.md) | Every `outbound` option with type, default and example: settings, runtime limits, client, proxy, pools, locks |
| [Multi-tenant applications](docs/multi-tenant.md) | Writing a `ScopeResolver`, scopes in commands and Messenger handlers, requests without a scope |
| [Console commands](docs/console-commands.md) | The seven `outbound:*` commands, endpoint keys and connection names |
| [Deployment](docs/deployment.md) | Cache warmer, read-only file systems, shared state and locks on several servers |
| [Testing](docs/testing.md) | Mocking endpoints in `KernelTestCase` and `WebTestCase` |

## 🧑‍💻 Contributing

Please have a look at [`CONTRIBUTING.md`](CONTRIBUTING.md).

## ⭐ License

This project is licensed under [MIT](LICENSE).
