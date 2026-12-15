<!-- file generated with AI assistance: Claude Code - 2026-06-09 19:27:00 UTC -->

# dmstr/api-configuration-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/api-configuration-bundle)](https://packagist.org/packages/dmstr/api-configuration-bundle) [![Tests](https://github.com/dmstr/api-configuration-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/api-configuration-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/api-configuration-bundle)](LICENSE)

Connections to external APIs as an API Platform resource: each `ApiConfiguration` row holds the endpoint and credentials of one upstream system in `configJson`, validated against the JSON Schema of its type. Secrets are encrypted at rest and masked on read, and every connection has a health check and, where the type supports it, an OAuth authorization flow. The bundle ships no connection type of its own: applications and other bundles add types as extensions that build the API clients. It builds on [dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) for the type schemas and [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle) for encryption and partial-UUID lookups.

## Installation

Requirements: PHP >= 8.5, Symfony 7 with SecurityBundle, Validator and ExpressionLanguage, API Platform 4, Doctrine ORM 3 with DoctrineBundle, [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle), [dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) ^0.7.0.

```bash
composer require dmstr/api-configuration-bundle
```

Symfony Flex registers the bundle. Without Flex, add it and the bundles it needs to `config/bundles.php`; without SecurityBundle, API Platform ignores the `security` expressions and the resource, which holds credentials, is open to anyone:

```php
Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle::class => ['all' => true], // optional
ApiPlatform\Symfony\Bundle\ApiPlatformBundle::class => ['all' => true],
Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle::class => ['all' => true],
Dmstr\OpenApiJsonSchema\OpenApiJsonSchemaBundle::class => ['all' => true],
Dmstr\ApiConfiguration\ApiConfigurationBundle::class => ['all' => true],
```

Import the bundle routes for the OAuth callback `/api/oauth/callback`, and create the table `dmstr_api_configuration` with Doctrine Migrations; with DoctrineMigrationsBundle installed, the bundle registers its migrations itself:

```yaml
# config/routes/dmstr_api_configuration.yaml
dmstr_api_configuration:
    resource: '@ApiConfigurationBundle/config/routes.yaml'
```

```bash
bin/console doctrine:migrations:migrate
```

## Configuration

The bundle has no configuration tree. The application provides one container parameter, the encryption key of dmstr/api-platform-utils-bundle and, with utils 0.10 or later, the `hydra:` prefix of API Platform:

```yaml
# config/services.yaml
parameters:
    app.oauth.redirect_uri: '%env(OAUTH_REDIRECT_URI)%'

# config/packages/dmstr_api_platform_utils.yaml
dmstr_api_platform_utils:
    credential_encryption:
        key: '%env(base64:CREDENTIALS_ENCRYPTION_KEY)%'

# config/packages/api_platform.yaml
api_platform:
    serializer:
        hydra_prefix: true
```

| Name | Purpose |
|---|---|
| `app.oauth.redirect_uri` (parameter) | Redirect URI of the OAuth flow, usually the public URL of `/api/oauth/callback`; the container does not build without it |
| `CREDENTIALS_ENCRYPTION_KEY` | Base64 key for the secrets in `configJson`, generated with `bin/console dmstr:generate-encryption-key` |
| `api_platform.serializer.hydra_prefix` | Needed from dmstr/api-platform-utils-bundle 0.10 on, which filters `/api/docs.jsonld` per caller and answers a document without classes when the prefix is off; admin UIs then lose the `health` and `authorize` actions |

Every operation checks one permission attribute:

| Permission | Grants |
|---|---|
| `apiconfig:read` | read configurations (secrets masked) and their health |
| `apiconfig:write` | create, replace, update and delete configurations |
| `apiconfig:authorize` | start the OAuth authorization flow |

The application needs a security voter that decides these attributes. Without one, every authenticated request gets 403, administrators included. [docs/permissions.md](docs/permissions.md) describes the voter contract and shows a minimal voter. Firewall, routes and parameters in detail: [docs/configuration.md](docs/configuration.md).

## Usage

A connection type needs a JSON Schema, registered as a schema provider, and an extension that builds the client ([docs/extensions.md](docs/extensions.md#registering-a-type)):

```php
final class ExampleExtension implements ApiExtensionInterface, SchemaProviderInterface
{
    public function getName(): string { return 'example'; }       // configJson.type
    public function getType(): string { return 'rest'; }          // configJson.endpoint_type
    public function getSchemaPath(): string { return __DIR__ . '/example.schema.json'; }

    public function createClient(array $config): ApiClientInterface
    {
        return new ExampleClient($config['base_url'], $config['token']); // secrets decrypted
    }
}
```

```yaml
# config/services.yaml: the provider tag is not autoconfigured
services:
    App\Api\ExampleExtension:
        tags: ['dmstr_openapi_json_schema.provider']
```

```bash
# Store a configuration, then check it
bin/console app:api:create "Example" @config/example.json --active
bin/console app:api-configuration:health 1a2b3c
```

| Entry point | Purpose |
|---|---|
| `GET`, `POST /api/admin/api_configurations` | list and create configurations |
| `GET`, `PUT`, `PATCH`, `DELETE /api/admin/api_configurations/{id}` | read and change one configuration |
| `GET /api/admin/api_configurations/{id}/health` | health check of a configuration |
| `GET /api/admin/api_configurations/{id}/authorize` | OAuth authorize URL, or a 303 redirect for browsers |
| `GET /api/oauth/callback` | OAuth callback, exchanges the code for tokens |
| `ApiClientFactory::createFromEntity()` | build the client of a stored configuration |
| `ApiConfigurationHealthChecker::check()` | health check from application code |
| `app:api:*`, `app:api-configuration:*` | console commands, see [docs/console-commands.md](docs/console-commands.md) |

## Features

- `ApiConfiguration` resource with filters, ordering and 30 items per page ([docs/resources.md](docs/resources.md))
- `configJson` validated against the JSON Schemas of all registered types ([docs/extensions.md](docs/extensions.md))
- Secret keys marked `writeOnly` in the type schema: encrypted at rest, masked on read, kept on update ([docs/secrets.md](docs/secrets.md))
- Extension registry with clients per type and optional capability interfaces, registered by autoconfiguration ([docs/extensions.md](docs/extensions.md))
- Health checks through the client or a lightweight probe, with one normalized result ([docs/resources.md](docs/resources.md#health))
- OAuth authorization-code flow with JSON response, browser redirect and server-side callback ([docs/resources.md](docs/resources.md#authorize-and-oauth-callback))
- Optional unique `sourceKey` per upstream source for deterministic ids of imported records ([docs/resources.md](docs/resources.md#source-key))
- Console commands to create, test, validate files, check health and encrypt existing rows ([docs/console-commands.md](docs/console-commands.md))
- Permission attributes instead of roles, declared at a container tag ([docs/permissions.md](docs/permissions.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
