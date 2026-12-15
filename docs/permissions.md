<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Permissions

[Documentation index](README.md) · [Package README](../README.md)

Every operation checks a permission attribute with `is_granted()`, not a role, because `configJson` holds the credentials of the upstream systems. Which roles hold a permission is decided by the application, so the bundle ships no default.

| Permission | Constant on `Dmstr\ApiConfiguration\Security\ApiConfigurationPermissions` | Operations |
|---|---|---|
| `apiconfig:read` | `READ` | `GET /api/admin/api_configurations`, `GET /api/admin/api_configurations/{id}`, `GET .../{id}/health` |
| `apiconfig:write` | `WRITE` | `POST /api/admin/api_configurations`, `PUT`, `PATCH`, `DELETE /api/admin/api_configurations/{id}` |
| `apiconfig:authorize` | `AUTHORIZE` | `GET .../{id}/authorize`, also its browser redirect |

`ApiConfigurationPermissions::all()` returns the three strings. The expressions do not use `object`, so API Platform checks them before it reads the item: a denied caller gets 403 before any 404 and cannot probe ids. The browser redirect of `authorize` runs before API Platform and checks `apiconfig:authorize` itself, also before the lookup. Secrets stay masked for every caller ([secrets.md](secrets.md)). With [dmstr/api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle), the `hydra:operation` list of an item shows only the operations the caller may use.

The OAuth callback `/api/oauth/callback` checks no permission, see [configuration.md](configuration.md#firewall).

The bundle requires Symfony SecurityBundle: without it API Platform ignores the `security` expressions and the resource would be open to anyone.

## The voter contract

The bundle declares its permission strings via the container tag `za7_core.permission` (attribute `permission`) on the carrier service `ApiConfigurationPermissions`. A platform bundle can collect this tag and map the permissions to roles in its configuration. The tag is a plain string, so the bundle depends on no such package: without a collector the tag has no effect. For example, a voter configured under `za7_core.permissions` takes:

```yaml
za7_core:
    permissions:
        apiconfig:read: [ROLE_ADMIN]
        apiconfig:write: [ROLE_ADMIN]
        apiconfig:authorize: [ROLE_ADMIN]
```

Without any voter that supports the attributes, all access is denied: 403 for authenticated requests, administrators included, and 401 or a login redirect for anonymous ones. This is deliberate: a missing voter fails closed.

## A minimal voter

Without such a platform bundle, the smallest voter grants all three permissions to one role:

```php
<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, mixed> */
final class ApiConfigurationVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'apiconfig:');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true);
    }
}
```

With autoconfiguration the voter is registered automatically. `getRoleNames()` does not resolve the role hierarchy; inject `RoleHierarchyInterface` if a parent role should grant the permissions too. Clients that open the authorize URL in a browser need `apiconfig:authorize` as well.

See also: [resources.md](resources.md), [configuration.md](configuration.md), [upgrading.md](upgrading.md)
