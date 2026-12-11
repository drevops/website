<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Hook;

use Drupal\bcg_test_generated\Entity\Node\Event;
use Drupal\bcg_test_generated\Entity\Node\Story;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Assigns the bcg_test_generated bundle classes to bundles no other class claims.
 *
 * The classes carry no #[Bundle] attribute: core applies attributes before
 * this alter hook, so a class declared with #[Bundle] for the same bundle is
 * already in place and is kept.
 *
 * @generated bundle_class_generator
 */
final class EntityBundleInfoAlterHook {

  /**
   * The bcg_test_generated bundle classes, keyed by entity type ID.
   */
  public const array CLASSES = [
    'node' => [
      Event::class,
      Story::class,
    ],
  ];

  /**
   * Implements hook_entity_bundle_info_alter().
   */
  #[Hook('entity_bundle_info_alter')]
  public function alter(array &$bundles): void {
    foreach (self::CLASSES as $entity_type_id => $classes) {
      // Skip before reading BUNDLE, which loads classes extending the entity
      // type's class.
      if (!isset($bundles[$entity_type_id])) {
        continue;
      }

      foreach ($classes as $class) {
        // A site without the bundle gets no class entry for it.
        if (isset($bundles[$entity_type_id][$class::BUNDLE])) {
          $bundles[$entity_type_id][$class::BUNDLE]['class'] ??= $class;
        }
      }
    }
  }

}
