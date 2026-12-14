<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Resources

[Documentation index](README.md) · [Package README](../README.md)

The bundle has one API resource, `ApiConfiguration`, under the route prefix `/admin` and the OpenAPI tag `System`. With API Platform's usual `/api` prefix the routes are `/api/admin/api_configurations...`. The paths below include that prefix.

## ApiConfiguration

| | |
|---|---|
| Routes | `GET`, `POST /api/admin/api_configurations`; `GET`, `PUT`, `PATCH`, `DELETE /api/admin/api_configurations/{id}`; `GET .../{id}/health`; `GET .../{id}/authorize` |
| Table | `dmstr_api_configuration` |
| Permission | `apiconfig:read` (reads, health), `apiconfig:write` (writes), `apiconfig:authorize` (authorize), see [permissions.md](permissions.md) |
| Pagination | 30 items per page |

| Field | Column | Type | Notes |
|---|---|---|---|
| `id` | `id` | UUID v4 | read-only |
| `name` | `name` | string, max. 255 | required |
| `sourceKey` | `source_key` | string or null, unique | see [Source key](#source-key) |
| `type` | `type` | string, max. 50 | read-only, copied from `configJson.type` |
| `endpointType` | `endpoint_type` | `rest` or `file` | read-only, copied from `configJson.endpoint_type` |
| `configJson` | `config_json` | JSON object | required, validated against the schema of its type; secrets masked, see [secrets.md](secrets.md) |
| `active` | `active` | boolean | default `true` |
| `createdAt` | `created_at` | datetime | read-only |
| `updatedAt` | `updated_at` | datetime | read-only, set on every update |

`type` and `endpointType` are not written directly: send `type` and `endpoint_type` inside `configJson`, and the entity copies them on every write. `configJson` must match one of the registered type schemas ([extensions.md](extensions.md)); a mismatch is a 422 with the failing fields, and without any registered type every write is rejected with "No API configuration type is registered". The OpenAPI document describes `configJson` as the `anyOf` of all registered type schemas.

The serialization group `api_configuration:ref` contains only `name`, for resources of other bundles that embed a reference to a configuration.

Filters:

- `name`: partial match, e.g. `?name=crm`
- `type`, `endpointType`: exact match, e.g. `?type=example`
- `active`: boolean, e.g. `?active=true`
- `createdAt`, `updatedAt`: date ranges, e.g. `?updatedAt[after]=2026-12-01`
- `order[name|type|endpointType|active|createdAt|updatedAt]`: `asc` or `desc`; there is no `order[id]`, because the id is random

## Health

`GET /api/admin/api_configurations/{id}/health` (operation `api_configuration_health`) runs `ApiConfigurationHealthChecker`, which the console command `app:api-configuration:health` and application code share. For a type with a [health probe](extensions.md#health-probes) it calls the probe with the decrypted configuration; otherwise it builds the client and calls `getHealthInfo()`. A failed check is a result with `status: error`, not an HTTP error; an unknown id is a 404.

The result follows the schema `src/Entity/ApiConfiguration/health.json`:

| Field | Type | Notes |
|---|---|---|
| `status` | `ok` or `error` | required |
| `authenticated` | boolean | required |
| `endpoint` | URI | required; `urn:dmstr:api-configuration:<id>` when the check failed before the endpoint was known |
| `responseTime` | number | required, milliseconds |
| `message` | string | optional |
| `metadata` | object | optional: `version`, `apiName`, `rateLimit` (`limit`, `remaining`, `reset` as ISO 8601), `custom` |
| `error` | object | optional: `code`, `message`, `details`; `code` is `HEALTH_CHECK_ERROR` when the client or probe threw |

```json
{
    "status": "ok",
    "authenticated": true,
    "endpoint": "https://api.example.com",
    "responseTime": 182.4,
    "metadata": { "apiName": "example", "version": "v2", "rateLimit": { "limit": 5000, "remaining": 4987 } }
}
```

## Authorize and OAuth callback

For a type whose extension implements `AuthorizableExtensionInterface` ([extensions.md](extensions.md#oauth-authorization)), the authorization-code flow runs in three steps:

1. `GET /api/admin/api_configurations/{id}/authorize` (operation `api_configuration_authorize`) returns the URL the user opens:

    ```json
    {
        "authorizeUrl": "https://auth.example.com/authorize?response_type=code&client_id=...&state=<id>",
        "redirectUri": "https://app.example.com/api/oauth/callback",
        "state": "<id>",
        "extensionType": "example"
    }
    ```

    The redirect URI is the parameter `app.oauth.redirect_uri`, or `?redirectUri=` if given; `state` is the configuration id. A type without an authorization flow answers 409, an unknown id 404.

2. The same URL answers a browser request with `303 See Other` and the authorize URL as `Location`, so a link in an admin UI leads to the provider in one hop; the request must pass the firewall like any API request. A request counts as a browser request when its `Accept` header names `text/html` before `application/ld+json` and `application/json`, as browsers do; a bare `*/*` stays on the JSON path. This path checks `apiconfig:authorize` before it looks up the id, so a denied caller always gets 403 (401 when anonymous), whether the id exists or not.

3. The provider redirects the browser to `GET /api/oauth/callback?code=...&state=<id>`. The callback looks up the configuration by `state`, calls `exchangeAuthorizationCode()` of the extension with the parameter `app.oauth.redirect_uri` and renders a small HTML page:

    | Status | Cause |
    |---|---|
    | 200 | tokens stored by the extension; the page shows the expiry it reported |
    | 400 | the provider sent `error`, `code` or `state` is missing, or the exchange failed (logged) |
    | 404 | no configuration for `state` |
    | 409 | the type has no authorization flow |

The callback needs the route import and public access, see [configuration.md](configuration.md#routes).

Both sub-resources carry `extraProperties: ['custom_action' => true]`, so [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle) 0.8 and later announces them as `schema:Action` in `/api/docs.jsonld`, and admin UIs that read it list them as actions. From utils 0.10 on this needs `api_platform.serializer.hydra_prefix: true`, see [configuration.md](configuration.md#api-platform-serializer).

## Source key

`sourceKey` is an optional, operator-defined key of the upstream source, unique across configurations and matching `^[a-z0-9][a-z0-9.-]{1,40}$` (e.g. `gitlab-example`, `crm-1234567`). An empty string is stored as `null`, and any number of configurations may leave it empty. The bundle only stores and validates the key; a duplicate is a 422.

Applications that import records from a source can derive deterministic identifiers from it, for example a UUID v5 of `<sourceKey>:<record type>:<external id>`: two installations that give the same source the same key then assign the same ids, and a record deleted and imported again keeps its id. Whether a key may change once records depend on it is up to the application.

See also: [extensions.md](extensions.md), [secrets.md](secrets.md), [permissions.md](permissions.md), [console-commands.md](console-commands.md)
