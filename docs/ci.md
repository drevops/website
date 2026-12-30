# Continuous Integration

For information on how CI works, see
[Vortex CI Documentation](https://www.vortextemplate.com/docs/continuous-integration).

## CI provider

This project uses [GitHub Actions](https://github.com/features/actions).

See [GitHub Actions documentation](https://www.vortextemplate.com/docs/continuous-integration/github-actions)
for setup and configuration details.

## Project-specific configuration

### The cached database is sanitized

The `fetch-database` job in `.github/workflows/build-test-deploy.yml` fetches a production dump, sanitizes it and saves it in the GitHub Actions cache. The repository is public and a fork pull request can restore that cache, so the dump must hold no personal data or credentials.

The job runs `vortex-provision-sanitize-db`, which does 2 things:

- `drush sql:sanitize` replaces account emails and passwords and empties the sessions table.
- `scripts/sanitize.sql` removes the content API keys, the private key, the login history, the audit trail and the preview tokens.

When you add a module that stores personal data or a credential in the database, add its table or column to `scripts/sanitize.sql`. Then change the version prefix of the cache keys in the workflow, so no job restores an older dump.

### The Diffy CLI is checked before it runs

`.github/workflows/test-vr.yml` compares the downloaded `diffy.phar` with a SHA-256 checksum. To update the CLI, change `DIFFY_CLI_VERSION` and `DIFFY_CLI_SHA256` together.
