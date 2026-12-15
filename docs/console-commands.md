<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Console commands

[Documentation index](README.md) · [Package README](../README.md)

| Command | Purpose |
|---|---|
| `app:api:create` | create a configuration from JSON |
| `app:api:test-connection` | authenticate against a REST configuration and fetch its projects |
| `app:api:validate-file` | check a file against a file-based configuration |
| `app:api-configuration:health` | run the health check of a configuration |
| `app:api-configuration:encrypt-secrets` | encrypt the secrets of stored rows |

Commands that take an `id` accept the full UUID or a unique prefix of it, e.g. `1a2b3c`; a prefix that matches several configurations is an error. Prefix lookups use native SQL for MySQL/MariaDB and PostgreSQL; on other platforms pass the full UUID.

## app:api:create

```bash
bin/console app:api:create <name> <config-json> [--active]
```

| Argument / option | Meaning |
|---|---|
| `name` | configuration name |
| `config-json` | the `configJson` object as a JSON string, or `@<path>` to read it from a file |
| `--active` | store the configuration active; without it the configuration is stored inactive |

The configuration is validated like an API write ([resources.md](resources.md#apiconfiguration)); violations are listed and the command fails. Secrets are encrypted on flush; with `-v` the stored configuration is printed with secrets masked.

```bash
bin/console app:api:create "Example" '{"type":"example","endpoint_type":"rest","base_url":"https://api.example.com","token":"secret"}' --active
bin/console app:api:create "Example" @config/example.json --active
```

## app:api:test-connection

```bash
bin/console app:api:test-connection <id>
```

Builds the client, calls `authenticate()` and then `getProjects()`, and prints the first five projects. An authentication failure prints the chain of causes (401, DNS, TLS, ...); `-v` adds the stack trace for other errors. A configuration whose `endpointType` is not `rest` exits with code 2 and a pointer to `app:api:validate-file`; an inactive one is tested with a warning.

## app:api:validate-file

```bash
bin/console app:api:validate-file <id> <file-path>
```

Checks a file before it goes to the import of a file-based configuration. The command delegates to the client (`FileApiClientInterface::validateFile()`, then `parseFile()`) and prints size, the parser's metadata and the item count. A client that is not a `FileApiClientInterface` exits with code 2 and a pointer to `app:api:test-connection`.

## app:api-configuration:health

```bash
bin/console app:api-configuration:health <id>
```

Runs the same check as `GET /api/admin/api_configurations/{id}/health` ([resources.md](resources.md#health)) and prints status, endpoint, response time, metadata and error. Exits with 0 for `status: ok` and 1 otherwise, so it fits monitoring scripts.

## app:api-configuration:encrypt-secrets

```bash
bin/console app:api-configuration:encrypt-secrets [--dry-run]
```

Encrypts the secret keys of all stored configurations that still hold them in clear and lists the changed rows. `--dry-run` only lists them. Idempotent, see [secrets.md](secrets.md#existing-rows).

## From other bundles

`dmstr:generate-encryption-key` (alias `app:generate-encryption-key`) belongs to [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle) and prints a new `CREDENTIALS_ENCRYPTION_KEY`.

See also: [resources.md](resources.md), [extensions.md](extensions.md), [secrets.md](secrets.md)
