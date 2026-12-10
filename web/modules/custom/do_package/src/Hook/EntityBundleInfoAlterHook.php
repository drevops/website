<?php

declare(strict_types=1);

namespace Drupal\do_package\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\do_package\Entity\Media\Package;

/**
 * Assigns the package bundle class to the package media type.
 */
final class EntityBundleInfoAlterHook {

  /**
   * Implements hook_entity_bundle_info_alter().
   */
  #[Hook('entity_bundle_info_alter')]
  public function alter(array &$bundles): void {
    if (isset($bundles['media'][Package::BUNDLE])) {
      $bundles['media'][Package::BUNDLE]['class'] = Package::class;
    }
  }

}
