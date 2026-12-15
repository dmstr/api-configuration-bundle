<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:34:02 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

PHPUnit runs in a CLI-only container with PHP 8.5 and `pdo_sqlite`; no host PHP and no database server are needed:

```bash
docker compose run --rm php
```

The container runs `composer install` and then `vendor/bin/phpunit`. The same suite runs on GitHub Actions (`.github/workflows/tests.yml`) for pushes to `main`, `master` and `feature/**` and for pull requests.

The HTTP tests boot `tests/Kernel/TestKernel.php`, a minimal application with SQLite in memory and a stateless firewall over `/api`. `TestHeaderAuthenticator` authenticates from the request headers `X-Test-Roles`, `X-Test-User` and `X-Test-Auth: anonymous`. The kernel has three variants, selected by the environment: `test` with `tests/Kernel/TestPermissionVoter.php`, a voter that follows the contract in [permissions.md](permissions.md); `test_no_voter` without any voter; `test_no_provider` without a configuration schema provider. The fixtures under `tests/Fixtures/` define the types `demo` and `authorizable-demo`.

Partial-UUID lookups use SQL functions that SQLite lacks, so the HTTP tests address configurations by their full UUID.

See also: [permissions.md](permissions.md)
