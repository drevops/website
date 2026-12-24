# Deployment

For information on how deployment works, see
[Vortex Deployment Documentation](https://www.vortextemplate.com/docs/deployment).

## Hosting provider

This project is hosted on [Lagoon](https://www.amazee.io/lagoon).

See [Lagoon hosting documentation](https://www.vortextemplate.com/docs/hosting/lagoon)
for setup and configuration details.

### Database refresh

To refresh the database in an existing Lagoon environment with production data:

```bash
VORTEX_DEPLOY_BRANCH=<YOUR/BRANCH-NAME> VORTEX_DEPLOY_ACTION=deploy_override_db ahoy deploy
```

### Database sanitization

Provisioning sanitizes every freshly imported database outside production, because `.env` sets `VORTEX_PROVISION_SANITIZE_DB_SKIP=0`. It replaces the email address and password of every account and runs `scripts/sanitize.sql`. An existing database that provisioning keeps isn't sanitized again.

Production passwords don't work on a sanitized copy. Use `ahoy login` locally, or `drush uli` in a deployed environment, to get a one-time login link.

To keep the real accounts in a local copy, set `VORTEX_PROVISION_SANITIZE_DB_SKIP=1` in `.env.local`.

### Hash salt

Every environment except local and CI needs a `DRUPAL_HASH_SALT` variable. Without it, the site and every Drush command stop with an error that names the variable.

The variable is set on the Lagoon project with the `global` scope, so every environment inherits it. A new value takes effect on the next deployment. Changing it invalidates one-time login links, form tokens and image style URLs that visitors already hold.

### Trusted hosts

Drupal answers only on the hosts in `LAGOON_ROUTES`, which Lagoon sets for each environment, the hosts in `DRUPAL_TRUSTED_HOSTS`, and the internal `nginx-php` service name. Any other host gets a `400`. When a new domain reaches the site through a proxy and isn't a Lagoon route, add it to `DRUPAL_TRUSTED_HOSTS`.

## Project-specific configuration

<!-- Add project-specific deployment configuration below -->
