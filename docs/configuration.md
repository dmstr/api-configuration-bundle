<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

The bundle has no configuration tree (extension alias `dmstr_api_configuration`, empty). What the application sets up is listed below.

## Container parameter `app.oauth.redirect_uri`

The authorize operation, its browser redirect and the OAuth callback read the parameter `app.oauth.redirect_uri`. The bundle does not define it, and the container does not build without it, also in applications that use no OAuth type:

```yaml
# config/services.yaml
parameters:
    app.oauth.redirect_uri: '%env(OAUTH_REDIRECT_URI)%'
```

Set it to the public URL of the callback route, e.g. `https://app.example.com/api/oauth/callback`, and register that URL with the OAuth provider. The authorize operation accepts `?redirectUri=` to override it per request; the callback route always uses the parameter for the token exchange. The environment variable name is the application's choice.

## Encryption key

The secrets in `configJson` are encrypted with `CredentialEncryption` of [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle), whose `credential_encryption.key` is mandatory. `CredentialEncryption` expects the 32 raw key bytes; the generated key is base64, so decode it in the configuration:

```yaml
# config/packages/dmstr_api_platform_utils.yaml
dmstr_api_platform_utils:
    credential_encryption:
        key: '%env(base64:CREDENTIALS_ENCRYPTION_KEY)%'
```

```bash
bin/console dmstr:generate-encryption-key   # prints CREDENTIALS_ENCRYPTION_KEY=...
```

| Environment variable | Purpose |
|---|---|
| `CREDENTIALS_ENCRYPTION_KEY` | base64 of the 32-byte key; changing it makes the stored secrets unreadable |

What happens with a missing or wrong key is described in [secrets.md](secrets.md#encryption-key).

## API Platform serializer

[dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle) 0.10 and later filter the Hydra documentation `/api/docs.jsonld` per caller, and answer a document without classes when API Platform's `hydra:` prefix is off, which is API Platform's default. Admin UIs that read the documentation then lose the resource and its `health` and `authorize` actions. Enable the prefix:

```yaml
# config/packages/api_platform.yaml
api_platform:
    serializer:
        hydra_prefix: true
```

Alternatively switch the utils filter off with `dmstr_api_platform_utils.discovery.filter_operations_by_security: false`. Utils 0.9 and earlier do not need the prefix.

## Routes

API Platform discovers the resource in the bundle's `src/Entity`. The resource uses the route prefix `/admin`, so with API Platform's usual `/api` prefix its routes are `/api/admin/api_configurations...`.

The OAuth callback is a controller route and needs an import:

```yaml
# config/routes/dmstr_api_configuration.yaml
dmstr_api_configuration:
    resource: '@ApiConfigurationBundle/config/routes.yaml'
```

The import loads the attribute routes of `src/Controller/`: `GET /api/oauth/callback`, route name `oauth_callback`. The path is absolute, so do not import it with a prefix. Without the import the authorize operation still returns an authorize URL, but the provider's redirect ends in a 404.

Two paths are fixed in the code: the callback at `/api/oauth/callback` and the browser redirect of the authorize operation, which matches `/api/admin/api_configurations/{id}/authorize`. Both assume that API Platform is mounted at `/api`.

## Firewall

The bundle requires Symfony SecurityBundle: every operation carries a `security` expression, and without SecurityBundle API Platform does not evaluate it. Put a firewall in front of `/api/admin`, and leave the callback reachable without a token, because the OAuth provider redirects the user's browser there:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/api/oauth/callback, roles: PUBLIC_ACCESS }
        - { path: ^/api/admin, roles: IS_AUTHENTICATED_FULLY }
```

The callback identifies the configuration by the OAuth `state` parameter, which is the configuration id, and checks no permission itself.

## Database

The entity `Dmstr\ApiConfiguration\Entity\ApiConfiguration` is mapped to the table `dmstr_api_configuration`; with `doctrine.orm.auto_mapping` Doctrine finds the attribute mapping in the bundle's `src/Entity`, otherwise add a mapping for it. With DoctrineMigrationsBundle the bundle prepends its migrations path (namespace `Dmstr\ApiConfiguration\Migrations`, directory `migrations/`), so `doctrine:migrations:migrate` creates and updates the table. Without DoctrineMigrationsBundle nothing is registered and the application creates the table itself.

| Migration | Change |
|---|---|
| `Version20260516000001` | creates `api_configuration` |
| `Version20260608210000` | renames it to `za7_api_configuration` |
| `Version20260713120000` | renames it to `dmstr_api_configuration` |
| `Version20261111100000` | adds the unique, nullable `source_key` |

## Schema cache

[dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) caches the unified schema of all configuration types in `cache.app` for its `cache_ttl` (default 3600 seconds). After adding or changing a type schema, clear the pool, otherwise validation and the OpenAPI document keep the old schema until the entry expires:

```bash
bin/console cache:pool:clear cache.app
```

## Prepended configuration

| Extension | Key | Value |
|---|---|---|
| `doctrine_migrations` | `migrations_paths` | `Dmstr\ApiConfiguration\Migrations` => the bundle's `migrations/` |

See also: [secrets.md](secrets.md), [permissions.md](permissions.md), [resources.md](resources.md)
