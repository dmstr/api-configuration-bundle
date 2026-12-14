<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Secrets

[Documentation index](README.md) · [Package README](../README.md)

`configJson` holds the credentials of the upstream systems. The keys a type declares as secret are encrypted at rest and never leave the API in clear.

## Marking secret keys

A type marks its secret keys in its own schema with the standard JSON Schema annotation `writeOnly`:

```json
{
    "properties": {
        "username": { "type": "string" },
        "password": { "type": "string", "writeOnly": true },
        "oauth": {
            "type": "object",
            "properties": {
                "client_secret": { "type": "string", "writeOnly": true }
            }
        }
    }
}
```

Marked keys are found in nested objects, local `$ref`s, `allOf`/`anyOf`/`oneOf`, `if`/`then`/`else`, array `items`, `additionalProperties` and `patternProperties`. The schema of a configuration is looked up by schema provider name, then by extension name, then by the `type` const or enum of the registered schemas. For an unknown type the marked keys of all schemas apply, so a missing mapping over-masks instead of leaking.

## Guarantees

- **Encrypted at rest.** Values are stored as `enc:v1:<ciphertext>` (libsodium secretbox via `Dmstr\ApiPlatformUtils\Service\CredentialEncryption`), whoever writes the entity: API, console or application code. A Doctrine `onFlush` listener encrypts on every insert and update.
- **Masked on read.** API responses contain `********` instead of the value, for every caller, administrators included. The configuration validator logs the masked configuration, and `app:api:create -v` prints it masked.
- **Kept on update.** In `PUT` and `PATCH`, an omitted key or the mask `********` keeps the stored value, `null` removes the key, any other value replaces it. Nothing is carried over when `type` changes.
- **Decrypted only for the client.** `ApiClientFactory::create()` and `createFromEntity()` decrypt before calling `ApiExtensionInterface::createClient()`, and health probes get the decrypted configuration. Code that reads secrets from `ApiConfiguration::getConfigJson()` itself, for example an `AuthorizableExtensionInterface` reading a client secret, decrypts with the service `Dmstr\ApiConfiguration\Security\ConfigSecrets` (`decrypt()`).

## Encryption key

The key is the `credential_encryption.key` of [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle), set up as in [configuration.md](configuration.md#encryption-key). The key is resolved only when a secret is encrypted or decrypted. A key that is not usable (wrong length, not decoded from base64) makes storing or using a secret fail with `Dmstr\ApiConfiguration\Security\SecretEncryptionException`; nothing is stored in clear, and configurations without secrets keep working. Changing the key makes the existing secrets unreadable.

## Existing rows

Rows stored before encryption at rest (bundle versions before 0.5.0) hold their secrets in clear. Encrypt them once after the upgrade; the command is idempotent and leaves encrypted values alone, so it can also run on every deployment:

```bash
bin/console app:api-configuration:encrypt-secrets --dry-run
bin/console app:api-configuration:encrypt-secrets
```

Rows that are updated through Doctrine are encrypted on the next flush anyway.

See also: [extensions.md](extensions.md), [configuration.md](configuration.md), [console-commands.md](console-commands.md)
