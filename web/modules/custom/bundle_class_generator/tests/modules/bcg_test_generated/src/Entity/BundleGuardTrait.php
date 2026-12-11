<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity;

/**
 * Rejects a bundle class that does not name its bundle.
 */
trait BundleGuardTrait {

  /**
   * {@inheritdoc}
   */
  public function __construct(array $values, string $entity_type, bool|string $bundle = FALSE, array $translations = []) {
    if (static::BUNDLE === NULL || static::BUNDLE === '') {
      throw new \LogicException(sprintf('Bundle class %s does not set the BUNDLE constant.', static::class));
    }

    parent::__construct($values, $entity_type, $bundle, $translations);
  }

}
