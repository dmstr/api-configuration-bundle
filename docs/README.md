<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [configuration.md](configuration.md) | Container parameter, encryption key, API Platform serializer, routes, firewall, migrations |
| [resources.md](resources.md) | The `ApiConfiguration` resource: routes, fields, filters, pagination, health, authorize, OAuth callback, source key |
| [extensions.md](extensions.md) | Adding a connection type: schema provider, extension, client interfaces, health probes, OAuth |
| [secrets.md](secrets.md) | Secret keys in `configJson`: marking, encryption at rest, masking, update rules, existing rows |
| [permissions.md](permissions.md) | Permission attributes, the container tag, writing a voter |
| [console-commands.md](console-commands.md) | All console commands with arguments, options and exit codes |
| [upgrading.md](upgrading.md) | Upgrade steps for breaking releases |
| [development.md](development.md) | Running the tests |

Where to start: [permissions.md](permissions.md), because without a voter every request is denied, then [extensions.md](extensions.md), because without a registered type no configuration is accepted.
