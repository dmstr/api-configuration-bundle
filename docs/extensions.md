<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Extensions

[Documentation index](README.md) · [Package README](../README.md)

The bundle ships no connection type. A type is added by the application or another bundle in up to two parts:

| Part | Interface | Needed for | Registration |
|---|---|---|---|
| Schema provider | `Dmstr\OpenApiJsonSchema\Interface\SchemaProviderInterface` | accepting the type in `configJson`, the OpenAPI document, finding its secrets | tag `dmstr_openapi_json_schema.provider`, set explicitly |
| Extension | `Dmstr\ApiConfiguration\Extension\ApiExtensionInterface` | building API clients, health checks via the client, OAuth | tag `dmstr_api_configuration.extension`, autoconfigured |

A type without a client, such as a connection that only another bundle reads, needs only the schema provider and, for health checks, a [health probe](#health-probes). One class may implement both interfaces; both use the same name, the value of `configJson.type`.

## The type schema

A JSON Schema per type. `type` and `endpoint_type` are constants, so the unified `anyOf` of all types picks the right branch; secret keys carry `"writeOnly": true` ([secrets.md](secrets.md)):

```json
{
    "type": "object",
    "required": ["type", "endpoint_type", "base_url", "token"],
    "properties": {
        "type": { "const": "example" },
        "endpoint_type": { "const": "rest" },
        "base_url": { "type": "string", "format": "uri" },
        "token": { "type": "string", "writeOnly": true }
    }
}
```

The schema is checked twice: by the entity validator against the unified schema of all types on every write, and by `ApiClientFactory` against the extension's own schema before a client is built. Keys starting with `_` are internal and skipped by the second check; `createFromEntity()` adds `_apiConfigurationId`.

## Registering a type

```php
use Dmstr\ApiConfiguration\ApiClient\ApiClientInterface;
use Dmstr\ApiConfiguration\Extension\ApiExtensionInterface;
use Dmstr\OpenApiJsonSchema\Interface\SchemaProviderInterface;

final class ExampleExtension implements ApiExtensionInterface, SchemaProviderInterface
{
    public function getName(): string { return 'example'; }    // configJson.type
    public function getType(): string { return 'rest'; }       // rest or file
    public function getSchemaPath(): string { return __DIR__ . '/example.schema.json'; }

    public function createClient(array $config): ApiClientInterface
    {
        // $config is validated against the schema, secrets are decrypted
        return new ExampleClient($config['base_url'], $config['token']);
    }
}
```

```yaml
# config/services.yaml
services:
    App\Api\ExampleExtension:
        tags: ['dmstr_openapi_json_schema.provider']
```

Autoconfiguration adds the extension tag; dmstr/openapi-json-schema-bundle tags schema providers only among its own services, so the provider tag is set by hand. After adding or changing a schema, clear `cache.app` ([configuration.md](configuration.md#schema-cache)).

## Clients

`ApiClientInterface` is the base of every client:

| Method | Purpose |
|---|---|
| `authenticate(): void` | throws `AuthenticationFailedException` with the transport exception as `previous`; use `AuthenticationFailedException::fromPrevious($apiName, $e)` |
| `getType()` | `rest` or `file` |
| `getApiName()` | the type name |
| `getHealthInfo()` | raw health data for the [health result](resources.md#health) |
| `getEndpoint()` | base URL, or a `file://` URI for file clients; must be a valid URI |
| `getProjects()`, `getTodos($projectId)`, `getTodo($projectId, $todoId)` | records of the source, raw |

The project and todo methods are part of the base interface. A type whose source has no projects returns empty results, or registers a [health probe](#health-probes) instead of a client when it only needs the health check.

Optional capabilities are separate interfaces; implement those the source supports, callers check `instanceof`:

| Interface | Methods |
|---|---|
| `RestApiClientInterface` | none, marker for REST clients |
| `FileApiClientInterface` | `parseFile()`, `validateFile()`, `getSupportedFormats()`, used by `app:api:validate-file` |
| `CustomerAwareApiClientInterface` | `getCustomers()` |
| `TodoListAwareApiClientInterface` | `getTodoLists($projectId)` |
| `UserAwareApiClientInterface` | `getUsers()` |
| `ChangeProbeInterface` | `hasChanges(\DateTimeInterface $since)`: at most one request and fail open; without it a source counts as always changed |

Application code builds clients through `ApiClientFactory`:

```php
$client = $clientFactory->createFromEntity($apiConfiguration);   // or ->create('example', $config)
$client->authenticate();
```

`create()` throws `\InvalidArgumentException` for an unknown type, `InvalidConfigurationException` (with `getErrors()` by JSON pointer) for a configuration that does not match the extension's schema, and `SecretEncryptionException` when a secret cannot be decrypted. `ApiExtensionRegistry` lists the registered extensions (`get()`, `has()`, `all()`, `getNames()`).

## Health probes

`Dmstr\ApiConfiguration\Health\HealthProbeInterface` checks one type without a client. Implementations are tagged `dmstr_api_configuration.health_probe` by autoconfiguration, and a probe takes precedence over the client of its type:

| Method | Purpose |
|---|---|
| `getName()` | the type name (`configJson.type`) |
| `getEndpoint(array $config)` | endpoint URI for the result |
| `probe(array $config)` | raw health data: `status`, `authenticated`, optional `message`, `metadata`, `error`; may throw |

Both methods receive the decrypted configuration. An exception becomes a result with `status: error`.

## OAuth authorization

An extension with an authorization-code flow also implements `Dmstr\ApiConfiguration\Extension\AuthorizableExtensionInterface`; without it the authorize operation answers 409:

| Method | Purpose |
|---|---|
| `buildAuthorizeUrl(ApiConfiguration $config, string $redirectUri, ?string $state)` | URL with client id, redirect URI, scopes and `state` (the configuration id) |
| `exchangeAuthorizationCode(ApiConfiguration $config, string $code, string $redirectUri)` | exchanges the code, stores the tokens itself and returns `expiresAt`, `accountId`, `tokenType`, no raw tokens |

Both methods receive the entity, whose secrets are encrypted: inject the service `Dmstr\ApiConfiguration\Security\ConfigSecrets` and read a client secret from `$secrets->decrypt($config->getConfigJson())`. The flow is described in [resources.md](resources.md#authorize-and-oauth-callback).

See also: [resources.md](resources.md), [secrets.md](secrets.md), [console-commands.md](console-commands.md)
