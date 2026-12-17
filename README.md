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
- [**Multi-tenant scopes**](docs/usage/multi-tenant.md): a `ScopeResolver` gives every request the settings of its site
- **Own log channel**: with MonologBundle, php-outbound logs to the `outbound` channel, so its messages can be routed and filtered on their own
- [**Console commands**](docs/reference.md): debug, lint, call, health check, cache flush and code generation from php-outbound
- [**Deployment ready**](docs/usage/deployment.md): a cache warmer generates the proxies, so a read-only file system works
- [**Test support**](docs/usage/testing.md): `OutboundTestTrait` from php-outbound works in `KernelTestCase` and `WebTestCase`

## 🔥 Installation

### Requirements

- PHP 8.2, 8.3, 8.4 or 8.5
- Symfony 7.4 or 8.x from 8.1 (needs PHP 8.4+)

### Composer

```bash
composer require konradmichalik/symfony-outbound-bundle
```

To read YAML OpenAPI documents or to use `outbound:spec:generate --diff`, also require `symfony/yaml` or `sebastian/diff`. Both are only suggested, see [Optional packages](docs/reference.md#optional-packages).

Symfony Flex registers the bundle. Without Flex, add it to `config/bundles.php`:

```php
KonradMichalik\OutboundBundle\OutboundBundle::class => ['all' => true],
```

## 🚀 Quick start

Declare the API as an interface carrying `#[Connection]` and annotate a method with an HTTP verb:

```php
use KonradMichalik\Outbound\Attribute\{Connection, Get};

#[Connection(baseUri: 'https://api.weather.example.com')]
interface WeatherApi
{
    /** @return array{city: string, temperature: float} */
    #[Get('/forecast/{city}')]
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

Everything else is opt-in on top of that: resources, base URIs and secrets from the bundle [settings](docs/configuration.md#settings), DTOs, retries, caching and status mapping, all declared with attributes. See the [php-outbound documentation](https://github.com/konradmichalik/php-outbound) for every attribute and the [configuration](docs/configuration.md) for every bundle option.

## 📚 Documentation

| Chapter | What's inside |
| --- | --- |
| [Usage](docs/usage.md) | [Multi-tenant applications](docs/usage/multi-tenant.md), [deployment](docs/usage/deployment.md) and [testing](docs/usage/testing.md) |
| [Configuration](docs/configuration.md) | Every `outbound` option with type, default and example: settings, runtime limits, client, proxy, pools, locks |
| [Reference](docs/reference.md) | The eight `outbound:*` console commands with options and example output |

## 🧑‍💻 Contributing

Please have a look at [`CONTRIBUTING.md`](CONTRIBUTING.md).

## ⭐ License

This project is licensed under [MIT](LICENSE.md).
