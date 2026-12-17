# Reference

The console commands the bundle registers.

## Console commands

The commands come from php-outbound. The bundle registers them with the application's container, so they see the same settings, caches and scope resolver as a request. Run any of them with `--help` for its full arguments.

An endpoint key is the interface short name and the method, `ContactsApi::find`. A connection is named after the interface that carries `#[Connection]`, without the `Api` suffix: `CrmApi` becomes `crm`.

| Command | Purpose |
| --- | --- |
| [`outbound:debug`](#outbounddebug) | Lists connections and endpoints with their effective configuration |
| [`outbound:lint`](#outboundlint) | Audits API declarations for likely mistakes |
| [`outbound:call`](#outboundcall) | Calls an endpoint, or shows the request with `--dry-run` |
| [`outbound:health`](#outboundhealth) | Runs all `#[HealthCheck]` endpoints and reports deprecations |
| [`outbound:cache:flush`](#outboundcacheflush) | Flushes the cached responses of a connection |
| [`outbound:make:dto`](#outboundmakedto) | Generates DTO scaffolds from a sample response |
| [`outbound:spec:generate`](#outboundspecgenerate) | Generates interfaces and DTOs from an OpenAPI document |
| [`outbound:spec:check`](#outboundspeccheck) | Compares a connection with its OpenAPI document and reports drift |

### `outbound:debug`

Lists connections and endpoints with their effective configuration.

```bash
bin/console outbound:debug [<connection>] [--format=text|json]
```

| Argument or option | Effect |
| --- | --- |
| `connection` | Only this connection |
| `--format` | `text` or `json`, default `text` |

<details>
<summary>Example output for the crm connection of the configuration example</summary>

```text
crm App\Api\CrmApi, base URI setting(crm.baseUri), auth Bearer, format PlainJson
+-------------------+--------+----------------+---------------------------+--------------------------+---------------------+---------+
| Endpoint          | Method | Path           | Returns                   | Cache                    | Retry               | Timeout |
+-------------------+--------+----------------+---------------------------+--------------------------+---------------------+---------+
| ContactsApi::find | GET    | /contacts/{id} | mapped App\Api\ContactDto | 600s (ContactsApi::find) | 2x (App\Api\CrmApi) | default |
+-------------------+--------+----------------+---------------------------+--------------------------+---------------------+---------+
```

</details>

### `outbound:lint`

Audits API declarations for likely mistakes.

```bash
bin/console outbound:lint [--strict]
```

`--strict` makes the command fail on warnings. It ends with a summary such as `1 connections, 1 endpoints, 0 warnings.`

### `outbound:call`

Calls an endpoint. Arguments are `name=value` pairs, with JSON values for objects and lists. `--dry-run` builds and shows the request without sending it. `--scope` runs the call with the settings of that scope and needs a [`ScopeResolver`](usage/multi-tenant.md).

```bash
bin/console outbound:call ContactsApi::find id=42 --dry-run
bin/console outbound:call ContactsApi::find id=42 --scope=site_a
```

| Argument or option | Effect |
| --- | --- |
| `endpoint` | Endpoint key, e.g. `ContactsApi::find` |
| `arguments` | `name=value` pairs; JSON values for objects and lists |
| `--scope` | Scope for runtime settings and secrets |
| `--dry-run` | Build and show the request without sending it |

<details>
<summary>Output of the dry run</summary>

```text
GET https://crm.example.com/contacts/42
Accept: application/json, application/problem+json;q=0.9
Authorization: [redacted]
```

</details>

### `outbound:health`

Runs all `#[HealthCheck]` endpoints and reports deprecations, ending with a summary such as `0 health checks, 0 failed.`

```bash
bin/console outbound:health
```

### `outbound:cache:flush`

Flushes the cached responses of a connection. The connection name is the one `outbound:debug` shows.

```bash
bin/console outbound:cache:flush crm
```

The command answers `Flushed tag outbound_crm.`

### `outbound:make:dto`

Generates DTO scaffolds from a sample response.

```bash
bin/console outbound:make:dto ContactDto --sample=contact.json --namespace='App\Dto' --output=src/Dto
```

| Argument or option | Effect |
| --- | --- |
| `class` | Name of the root DTO class |
| `--sample` | JSON file with a sample response |
| `--namespace` | Namespace of the generated classes |
| `--output` | Target directory |
| `--key-case` | `none` keeps the keys, `camel` converts snake_case and kebab-case keys to camelCase properties. Default `none` |
| `--force` | Overwrite existing files |

<details>
<summary>Output for a contact with a nested company</summary>

```text
written src/Dto/CompanyDto.php
written src/Dto/ContactDto.php
Review the generated code before committing it.
```

</details>

### `outbound:spec:generate`

Generates interfaces and DTOs from an OpenAPI 3 document in JSON or YAML. YAML needs `symfony/yaml` and `--diff` needs `sebastian/diff`, see [Optional packages](#optional-packages).

```bash
bin/console outbound:spec:generate Petstore --spec=petstore.yaml --namespace='App\Petstore' --output=src/Petstore
```

| Argument or option | Effect |
| --- | --- |
| `name` | Name of the API: `Petstore` gives `PetstoreApi` and the connection `petstore` |
| `--spec` | OpenAPI 3 document, JSON or YAML, as a file or an `https` URL |
| `--namespace` | Root namespace; interfaces go to `\Api`, DTOs to `\Dto` |
| `--output` | Target directory |
| `--force` | Overwrite existing files |
| `--diff` | Write nothing, show how the existing files differ from the output |

<details>
<summary>Output for a document with one Pet schema</summary>

```text
written src/Petstore/Dto/Pet.php
written src/Petstore/Api/PetstoreApi.php
written src/Petstore/Api/DefaultApi.php
Review the generated code before committing it.
```

</details>

### `outbound:spec:check`

Compares the interfaces of one connection with an OpenAPI 3 document and reports where they drift apart. The exit code is 1 when a finding reaches `--fail-on`. Options and rules: [core reference](https://github.com/konradmichalik/php-outbound/blob/main/docs/reference/commands.md#outboundspeccheck).

```bash
bin/console outbound:spec:check petstore --spec=petstore.yaml --fail-on=warning
```

### Optional packages

The bundle requires neither package, `outbound:spec:check` works without them on JSON specs:

| Package | Needed for | Without it |
| --- | --- | --- |
| `symfony/yaml` | Reading YAML OpenAPI documents with `outbound:spec:generate` and `outbound:spec:check` | The command ends with exit code 2 and names the package |
| `sebastian/diff` | `outbound:spec:generate --diff` | The option ends with exit code 2 and names the package |

```bash
composer require symfony/yaml sebastian/diff
```

## See also

- [Multi-tenant applications](usage/multi-tenant.md): scopes for `--scope`
