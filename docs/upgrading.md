<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:19 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## 0.9.x to 0.10.0

A failed health check without an endpoint reports `endpoint` as `urn:dmstr:api-configuration:<id>` instead of `urn:za7:api-configuration:<id>`. This happens when the client or the probe of a configuration cannot be built, for example for a type without a registered extension. Code that recognises such results by the old prefix, such as a dashboard filter or a monitoring rule, has to match the new one; a check on `status: error` needs no change.

The health schema `src/Entity/ApiConfiguration/health.json` has the `$id` `urn:dmstr:api-configuration:schema:health` instead of a URL on an internal host. The bundle does not publish the schema, so only a copy of the file in an application is affected.
