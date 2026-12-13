# Console commands `outbound:*`

```bash
bin/console outbound:debug
bin/console outbound:lint
bin/console outbound:call <endpoint> [<name=value>...] [--scope=SCOPE] [--dry-run]
bin/console outbound:health
bin/console outbound:cache:flush <connection>
bin/console outbound:make:dto
bin/console outbound:generate
```

The commands come from php-outbound. The bundle registers them with the application's container, so they see the same settings, caches and scope resolver as a request. Run any of them with `--help` for its full arguments.

An endpoint key is the interface short name and the method, `ContactsApi::find`. A connection is named after the interface that carries `#[Connection]`, without the `Api` suffix: `CrmApi` becomes `crm`.

## `outbound:debug`

Lists connections and endpoints with their effective configuration.

```bash
bin/console outbound:debug
```

## `outbound:lint`

Audits API declarations for likely mistakes.

```bash
bin/console outbound:lint
```

## `outbound:call`

Calls an endpoint. Arguments are `name=value` pairs. `--dry-run` builds and shows the request without sending it. `--scope` runs the call with the settings of that scope and needs a [`ScopeResolver`](usage/multi-tenant.md).

```bash
bin/console outbound:call ContactsApi::find id=42 --dry-run
bin/console outbound:call ContactsApi::find id=42 --scope=site_a
```

## `outbound:health`

Runs all `#[HealthCheck]` endpoints and reports deprecations.

```bash
bin/console outbound:health
```

## `outbound:cache:flush`

Flushes the cached responses of a connection.

```bash
bin/console outbound:cache:flush crm
```

## `outbound:make:dto`

Generates DTO scaffolds from a sample response.

```bash
bin/console outbound:make:dto --help
```

## `outbound:generate`

Generates interfaces and DTOs from an OpenAPI document.

```bash
bin/console outbound:generate --help
```

## See also

- [Multi-tenant applications](usage/multi-tenant.md): scopes for `--scope`
