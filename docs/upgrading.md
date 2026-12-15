<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:19 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## 0.9.x to 0.10.0

A failed health check without an endpoint reports `endpoint` as `urn:dmstr:api-configuration:<id>` instead of `urn:za7:api-configuration:<id>`. This happens when the client or the probe of a configuration cannot be built, for example for a type without a registered extension. Code that recognises such results by the old prefix, such as a dashboard filter or a monitoring rule, has to match the new one; a check on `status: error` needs no change.

The health schema `src/Entity/ApiConfiguration/health.json` has the `$id` `urn:dmstr:api-configuration:schema:health` instead of a URL on an internal host. The bundle does not publish the schema, so only a copy of the file in an application is affected.

## 0.9.0 to 0.9.1

dmstr/openapi-json-schema-bundle ^0.7.0 is required; ^0.6.0 is no longer allowed. The bundle's own code is unchanged. Applications that call the dependency's `InputSchemaValidator` themselves: see its changelog 0.7.0 for the exception classes it throws now.

## 0.7.x to 0.8.0

dmstr/openapi-json-schema-bundle ^0.6.0 is required. Run `bin/console cache:pool:clear cache.app` after the upgrade: a warm `cache.app` still serves the old unified schema `{"anyOf": []}` until `cache_ttl` (default 3600 seconds) expires, and until then writes without a registered configuration type fail with HTTP 500 instead of the violation "No API configuration type is registered".

## 0.5.x to 0.6.0

The operations check permission attributes instead of `ROLE_ADMIN`, so an application without a voter for them loses all access after the upgrade.

1. Provide a voter for `apiconfig:read`, `apiconfig:write` and `apiconfig:authorize`, see [permissions.md](permissions.md). If the application already has a permission voter driven by a role-to-permission map, add the three attributes to its admin role instead, e.g. under `za7_core.permissions` as shown there.
2. Grant `apiconfig:authorize` to clients that open the authorize URL in a browser; before 0.6 any authenticated caller got the redirect.
3. Require `symfony/security-bundle` with a firewall in front of `/api/admin`, and PHP >= 8.5.
4. Deploy the voter and the bundle together. Until both are in place, every request to the resource gets 403.

## 0.4.x to 0.5.0

Secrets are encrypted at rest and masked on read, and reads require `ROLE_ADMIN` (replaced by permissions in 0.6.0).

1. Mark the secret keys of every type schema with `"writeOnly": true` ([secrets.md](secrets.md#marking-secret-keys)).
2. Configure the encryption key ([configuration.md](configuration.md#encryption-key)).
3. Encrypt the existing rows with `bin/console app:api-configuration:encrypt-secrets` ([secrets.md](secrets.md#existing-rows)).
4. Adapt API clients to the slimmer `ApiClientInterface`: `getCustomers()`, `getTodoLists()` and `hasChanges()` moved to capability interfaces, and `authenticate()` returns nothing and throws `AuthenticationFailedException`. Code that reads secrets from the entity decrypts them with `ConfigSecrets`. The [CHANGELOG](../CHANGELOG.md) lists every change of this release.

See also: [permissions.md](permissions.md), [secrets.md](secrets.md)
