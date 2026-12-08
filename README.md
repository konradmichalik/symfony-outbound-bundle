# Outbound bundle

[php-outbound](https://github.com/konradmichalik/php-outbound) turns API interfaces with `#[Connection]` or `#[Resource]` into typed HTTP clients, but on its own a Symfony application has to wire its cache, state store, locks, settings and HTTP client by hand. This bundle does that wiring once: API interfaces become autowirable services, and cache, state, locks and settings come from the application's own components. Design notes and open decisions are in [CONCEPT.md](CONCEPT.md).

## ✨ Features

- **Autowired API clients**: interfaces under the `App\` resource scan are registered as services, others via [`discover`](docs/configuration.md#discover)
- [**Lazy settings**](docs/configuration.md#settings): each `Setting()` and `Secret()` value is resolved when it is read, so a missing env variable only breaks the calls that need it
- [**Application caches and locks**](docs/configuration.md#cachepool): responses in a tag aware pool, breaker and rate limit state in a second pool, refresh locks from symfony/lock
- [**Own HTTP client**](docs/configuration.md#http_client): default options and the logger of the app client never reach third party APIs, the profiler still traces calls
- [**Multi-tenant scopes**](docs/multi-tenant.md): a `ScopeResolver` gives every request the settings of its site
- [**Console commands**](docs/console-commands.md): debug, lint, call, health check, cache flush and code generation from php-outbound
- [**Deployment ready**](docs/deployment.md): a cache warmer generates the proxies, so a read-only file system works
- [**Test support**](docs/testing.md): `OutboundTestTrait` from php-outbound works in `KernelTestCase` and `WebTestCase`

## 🔥 Installation

### Requirements

- PHP 8.2+
- Symfony 7.4
- php-outbound 0.2, installed from Packagist as a dependency

### Composer

> [!IMPORTANT]
> The bundle is not on Packagist yet. Add the repository as a VCS source first. The repository is private, so Composer needs a GitHub token with access to it, set up as described in [Composer's authentication docs](https://getcomposer.org/doc/articles/authentication-for-private-packages.md#github-oauth).

```bash
composer config repositories.outbound-bundle vcs https://github.com/konradmichalik/symfony-outbound-bundle
composer require konradmichalik/outbound-bundle:dev-main
```

There is no Flex recipe, so add the bundle to `config/bundles.php`:

```php
KonradMichalik\OutboundBundle\OutboundBundle::class => ['all' => true],
```

## 🚀 Quick start

Declare the API as interfaces under `src/`, configure its settings and inject it. `CrmApi` carries the connection and auth, `ContactsApi` inherits them by extending it. How to declare endpoints, parameters and errors is described in the [php-outbound documentation](https://github.com/konradmichalik/php-outbound).

```php
// src/Api/CrmApi.php, ContactsApi.php and ContactDto.php share this namespace and imports
namespace App\Api;

use KonradMichalik\Outbound\Attribute as Outbound;
use KonradMichalik\Outbound\Value\{Secret, Setting};

#[Outbound\Connection(baseUri: new Setting('crm.baseUri'), allowedHosts: ['crm.example.com'])]
#[Outbound\Auth\Bearer(token: new Secret('crm.token'))]
interface CrmApi {}

// src/Api/ContactsApi.php
#[Outbound\Resource('/contacts')]
interface ContactsApi extends CrmApi
{
    #[Outbound\Get('/{id}')]
    public function find(int $id): ContactDto;
}

// src/Api/ContactDto.php
final readonly class ContactDto
{
    public function __construct(public int $id, public string $name) {}
}
```

```yaml
# config/packages/outbound.yaml
outbound:
    settings:
        crm.baseUri: '%env(CRM_BASE_URI)%'
        crm.token: 'env:CRM_TOKEN'
```

A `Setting()` takes any value, here a Symfony env placeholder. A `Secret()` only takes the name of an environment variable as `env:NAME`, so the token itself never enters the container. Set both variables in `.env.local` or the server environment.

```php
// src/Controller/ContactController.php
use App\Api\ContactsApi;
use Symfony\Component\HttpFoundation\{JsonResponse, Response};
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ContactController
{
    public function __construct(private ContactsApi $contacts) {}

    #[Route('/contacts/{id}')]
    public function show(int $id): Response
    {
        return new JsonResponse($this->contacts->find($id));
    }
}
```

With `CRM_BASE_URI=https://crm.example.com`, `$this->contacts->find(42)` sends `GET https://crm.example.com/contacts/42` with the bearer token from `CRM_TOKEN` and maps the JSON response to a `ContactDto`. To check the setup without calling the CRM, show the request the bundle would send:

```bash
bin/console outbound:call ContactsApi::find id=42 --dry-run
```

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
