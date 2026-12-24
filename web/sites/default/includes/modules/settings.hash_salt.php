<?php

/**
 * @file
 * Hash salt settings.
 */

declare(strict_types=1);

// The fallback salt is derived from the database host name, which is not a
// secret in a hosted environment.
if (!empty(getenv('LAGOON_KUBERNETES')) && empty(getenv('DRUPAL_HASH_SALT'))) {
  throw new \RuntimeException('The DRUPAL_HASH_SALT environment variable is required in Lagoon environments.');
}
