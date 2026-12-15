<!-- file generated with AI assistance: Claude Code - 2026-10-08 13:38:06 UTC -->

# Changelog

All notable changes to this bundle. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/) and come from the Git tags.

## [Unreleased]

### Added

- `LICENSE` file (MIT, as declared in `composer.json`).

### Changed

- **Breaking:** a failed health check without an endpoint reports `endpoint` as `urn:dmstr:api-configuration:<id>` instead of `urn:za7:api-configuration:<id>`; the health schema `health.json` has the `$id` `urn:dmstr:api-configuration:schema:health` instead of a URL on an internal host. See [docs/upgrading.md](docs/upgrading.md#09x-to-0100).
- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (configuration, resources, extensions, secrets, permissions, console commands, upgrading, development). The README now documents the required parameter `app.oauth.redirect_uri`, the route import for the OAuth callback, the migrations, the bundles to register without Flex and `api_platform.serializer.hydra_prefix: true`, which dmstr/api-platform-utils-bundle 0.10 and later need for `/api/docs.jsonld`.
- The package description names the encrypted secrets instead of "type+credentials".
- The help of `app:api:create` describes the registered types instead of basecamp2, github and gitlab, which the bundle does not ship, and notes that a configuration without `--active` is stored inactive.

### Fixed

- `GET /api/admin/api_configurations/{id}/health` answered 500 for an unknown id; it answers 404, as `authorize` does.
- The browser path of `authorize` skipped every request whose `Accept` header contained `*/*`, so real browsers, which send `text/html` with a `*/*` fallback, got the JSON body instead of the `303` redirect.

### Development

- The source key test data uses `gitlab-example`.

## [0.9.1] - 2026-12-15

### Changed

- Requires `dmstr/openapi-json-schema-bundle` `^0.7.0`; `^0.6.0` is no longer allowed. The bundle's own code is unchanged, it uses only `SchemaRegistry` and the schema provider interface. Applications that call the dependency's `InputSchemaValidator` themselves: see its changelog 0.7.0 for the exception classes it throws now.

### Development

- The test suite runs against `dmstr/api-platform-utils-bundle` 0.11 again: the two tests that read a discovery document (`CustomActionHydraDocumentationTest`, `NoProviderOpenApiTest`) read it as a user who holds the bundle's permissions, because 0.11 filters these documents per caller, and the test kernel sets `api_platform.serializer.hydra_prefix: true`, without which 0.11 answers `/api/docs.jsonld` without classes.

## [0.9.0] - 2026-11-26

The `health` and `authorize` sub-resources are marked as custom actions for `dmstr/api-platform-utils-bundle` 0.8.0, which classifies custom actions by an explicit marker only ([utils CHANGELOG 0.8.0](https://github.com/dmstr/api-platform-utils-bundle/blob/0.8.0/CHANGELOG.md#080-2026-11-26)). This is a minor release because the Hydra output in `/api/docs.jsonld` changes under utils 0.8.

### Changed

- `GET /api/admin/api_configurations/{id}/health` and `GET /api/admin/api_configurations/{id}/authorize` carry `extraProperties: ['custom_action' => true]`. Behaviour, security and output of both operations are unchanged.
- Effect per utils version: 0.6 and 0.7 ignore the key, nothing changes. From 0.8 on, both operations stay announced as `schema:Action` in `/api/docs.jsonld` and admin UIs keep listing them in their actions menu; without the marker they would lose both.

## [0.8.0] - 2026-11-26

Support for `dmstr/openapi-json-schema-bundle` 0.6.0, whose `SchemaRegistry::getUnifiedSchema()` returns the boolean schema `false` when no provider is registered, instead of an object with an empty `anyOf` ([Issue #16](https://github.com/dmstr/api-configuration-bundle/issues/16)).

### Changed

- **`dmstr/openapi-json-schema-bundle ^0.6.0` is required** (before: `*`). Consumers that pin `^0.5` stay on 0.7.0.
- **`ApiConfigurationSchemaProvider::getUnifiedSchema()` returns `array|bool`** (before: `array`); it returns `false` when no configuration type is registered. Callers that type the result as `array` have to handle `false`.
- Without a registered configuration type, the OpenAPI document describes `configJson` as `{"description": "…No API configuration type is registered…", "anyOf": [{"not": {"description": "…"}}]}`, a schema that matches no value, instead of an open `type: object`. The output with registered types is unchanged.

### Fixed

- `ApiConfigurationSchemaProvider::getUnifiedSchema()` threw a `TypeError` without a registered configuration type (Issue #16).
- `ApiConfiguration::getJsonSchema('config')` read `anyOf` from the boolean `false` without a registered configuration type, which emitted a PHP warning ("Trying to access array offset on value of type bool", an exception where warnings are turned into exceptions) and left `anyOf` as `null`, so the OpenAPI document showed an open `type: object` for `configJson` (Issue #16).
- `ApiConfigurationValidator` again reports "No API configuration type is registered; install or enable an extension that provides a configuration schema" without a registered configuration type; with 0.6.0 it had fallen back to the generic "Configuration validation failed" message, because it only recognised the empty `anyOf` (Issue #16). The warning is still logged.

### Upgrade

- Run `bin/console cache:pool:clear cache.app` after the upgrade. A warm `cache.app` still serves the old unified schema `{"anyOf": []}` under `dmstr_openapi_json_schema_unified` until `cache_ttl` (default 3600 s) expires. Until then, writes without a registered configuration type are still rejected, but opis throws `Opis\JsonSchema\Exceptions\InvalidKeywordException` ("anyOf must have at least one element", HTTP 500) instead of the clear violation.

## [0.7.0] - 2026-11-11

### Added

- `ApiConfiguration::$sourceKey` (column `source_key`, migration `Version20261111100000`): an optional, operator-defined key of the upstream source, unique across configurations, pattern `^[a-z0-9][a-z0-9.-]{1,40}$`. Applications derive deterministic ids of imported records from it, see [Source key](docs/resources.md#source-key).

## [0.6.0] - 2026-10-28

Access to `ApiConfiguration` is decided by permission attributes instead of a fixed role, so applications choose who may read, write and authorize configurations. The changes break consumers in the ways listed under "Breaking changes"; the migration is described in the README under [Migrating from 0.5](docs/upgrading.md#05x-to-060).

### Breaking changes

- **Permission attributes replace the role check.** `Get`, `GetCollection` and `health` check `apiconfig:read`; `Post`, `Put`, `Patch` and `Delete` check `apiconfig:write`; `authorize` checks `apiconfig:authorize` (before: `ROLE_ADMIN` for every operation). The constants are in `Dmstr\ApiConfiguration\Security\ApiConfigurationPermissions` and are tagged `za7_core.permission` for applications that collect them.
- **Without a permission voter every operation answers `403`.** The bundle grants nothing itself; the application needs a voter that grants the three attributes. Denied callers get `403` before any `404`.
- **The browser path of `authorize` is hardened.** `GET /api/admin/api_configurations/{id}/authorize` with `Accept: text/html` checks `apiconfig:authorize` before looking up the configuration and answers `403` when denied, `401` for anonymous callers; before, any authenticated caller got the `303` redirect.
- **`symfony/security-bundle` and `symfony/expression-language` are required** (`require` instead of `require-dev`); the application needs a firewall in front of `/api/admin`.
- **PHP >= 8.5** is required.

### Added

- Tests: an HTTP test kernel under `tests/` (header authentication via `X-Test-Roles`, `X-Test-User` and `X-Test-Auth: anonymous`, a test permission voter, SQLite in memory) that runs the operations through the full request pipeline, including a kernel without a voter.

## [0.5.0] - 2026-10-10

Secure storage and transport of the credentials in `configJson` ([Issue #8](https://github.com/dmstr/api-configuration-bundle/issues/8)) and a slimmer client contract ([Issue #9](https://github.com/dmstr/api-configuration-bundle/issues/9)). The changes break consumers in the ways listed under "Breaking changes". 0.5.0-beta1 contained everything below except the removal of `order[id]` ("Changed").

### Breaking changes

- **Reads require `ROLE_ADMIN`.** `GET /api/admin/api_configurations`, `GET /api/admin/api_configurations/{id}` and `GET /api/admin/api_configurations/{id}/health` answer `403` for non-admin users (before: `ROLE_USER`). There is no option to restore the old behaviour.
- **Secrets are masked in responses.** Keys marked `writeOnly` in the type schema come back as `********`, also for administrators. Clients that read credentials over the API no longer get them.
- **Secrets are encrypted at rest.** `ApiConfiguration::getConfigJson()` returns `enc:v1:…` for marked keys after a flush. Code that reads secrets from the entity directly (instead of through `ApiClientFactory`) has to decrypt with `ConfigSecrets::decrypt()`, for example an `AuthorizableExtensionInterface` that reads a client secret in `buildAuthorizeUrl()`.
- **A usable encryption key is required** as soon as a configuration holds a marked secret: `dmstr_api_platform_utils.credential_encryption.key: '%env(base64:CREDENTIALS_ENCRYPTION_KEY)%'`. Without it, persisting or using the secret throws `SecretEncryptionException`.
- **`ApiClientInterface` is slimmer** (Issue #9). `getCustomers()`, `getTodoLists()` and `hasChanges()` moved to the capability interfaces `CustomerAwareApiClientInterface`, `TodoListAwareApiClientInterface` and `ChangeProbeInterface`. Clients implement only what their source supports and drop their stubs (`return []`, `return true`); callers check `instanceof` and treat a client without `ChangeProbeInterface` as "always changed".
- **`authenticate(): void` throws** (Issue #9) `AuthenticationFailedException` with the transport exception as `previous`, instead of returning `false`. Implementations rethrow via `AuthenticationFailedException::fromPrevious($apiName, $e)`; callers catch instead of checking the return value.
- **`ApiClientFactory::create()` validates the configuration** against the extension's `schema.json` before `createClient()` (Issue #9) and throws `InvalidConfigurationException` (an `\InvalidArgumentException`) naming the failing field. Configurations that an extension accepted despite its own schema are now rejected. Keys starting with `_` (`_apiConfigurationId`) are not validated.
- **Constructor signatures**: `ApiClientFactory`, `ApiConfigurationValidator` and `CreateApiConfigurationCommand` take an additional `ConfigSecrets` argument; `ApiConfigurationHealthProvider` and `ApiConfigurationHealthCommand` take `ApiConfigurationHealthChecker` instead of `ApiClientFactory` and `HealthNormalizer` (only relevant when they are instantiated manually instead of autowired).

### Added

- Secret keys are declared in the type schema with `"writeOnly": true`; the existing type schemas in the consuming bundles and applications need the marker on their `password`, `token`, `client_secret` and equivalent keys.
- Encryption at rest of the marked keys with `CredentialEncryption` (Doctrine `onFlush` listener).
- Masking of the marked keys in API responses and in the validator's logs.
- Update rule: an omitted secret or the mask keeps the stored value, `null` removes it.
- Console command `app:api-configuration:encrypt-secrets` (`--dry-run`) to encrypt the secrets of existing rows, idempotent.
- `HealthProbeInterface` (Issue #9): a health check per type without the project-management client methods, autoconfigured. Schema-only types (no `ApiExtensionInterface`) answer the health route and command instead of "Unsupported API name"; a probe takes precedence over the client-based check.
- `ApiConfigurationHealthChecker`: the health check shared by the health route, the health command and application dashboards.

### Changed

- `GET /api/admin/api_configurations` no longer offers `order[id]`. The identifier is a random UUID v4, so sorting by it has no meaning; admin UIs that derive sortable columns from the offered `order[...]` parameters no longer show a sort control for it. Requests that still send `order[id]` are not sorted by it.

### Fixed

- `GET /api/admin/api_configurations/{id}/health` in JSON-LD returned `metadata` and `error` as `hydra:Collection` without their keys (Issue #9); the operation now normalizes nested arrays raw (`api_sub_level`).
- Write operations returned HTTP 500 (`anyOf must have at least one element`) when no configuration schema was registered ([Issue #5](https://github.com/dmstr/api-configuration-bundle/issues/5)); the validator now reports a violation (HTTP 422). The root cause, the empty `anyOf` from `SchemaRegistry`, is tracked in dmstr/openapi-json-schema-bundle#3.
- `symfony/validator` is declared as a dependency; it was used directly but only installed transitively.
- `app:api:validate-file` called the non-existent `ApiConfiguration::getFileConfig()` (a leftover from file configurations with a `format` key) and failed with a PHP error; it now builds the client and delegates to `FileApiClientInterface::validateFile()` and `parseFile()`, so every file type validates its own format.
- `app:api:test-connection` called the non-existent `ApiConfiguration::getCredentials()` and failed with a PHP error; it now builds the client from the entity.

## 0.4.0 and earlier

See the git history.

[Unreleased]: https://github.com/dmstr/api-configuration-bundle/compare/0.9.1...HEAD
[0.9.1]: https://github.com/dmstr/api-configuration-bundle/compare/0.9.0...0.9.1
[0.9.0]: https://github.com/dmstr/api-configuration-bundle/compare/0.8.0...0.9.0
[0.8.0]: https://github.com/dmstr/api-configuration-bundle/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/dmstr/api-configuration-bundle/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/dmstr/api-configuration-bundle/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/dmstr/api-configuration-bundle/compare/0.4.0...0.5.0
