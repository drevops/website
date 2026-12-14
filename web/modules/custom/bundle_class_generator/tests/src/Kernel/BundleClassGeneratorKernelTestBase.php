<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;

/**
 * Sets up the story and event bundles of the conversion fixtures.
 *
 * The bundles and fields match tests/fixtures/config, which the classes in
 * bcg_test_generated are generated from.
 */
abstract class BundleClassGeneratorKernelTestBase extends KernelTestBase {

  /**
   * The fixture fields: type, settings and bundles, keyed by field name.
   */
  protected const array FIELDS = [
    'field_bcg_subtitle' => ['string', [], ['bcg_event', 'bcg_story']],
    'field_bcg_featured' => ['boolean', [], ['bcg_story']],
    'field_bcg_organiser' => ['entity_reference', ['target_type' => 'user'], ['bcg_event']],
  ];

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'node',
    'bundle_class_generator',
    'bcg_test_generated',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['field', 'system', 'node']);

    NodeType::create(['type' => 'bcg_story', 'name' => '[TEST] Story'])->save();
    NodeType::create(['type' => 'bcg_event', 'name' => '[TEST] Event'])->save();

    foreach (self::FIELDS as $field_name => [$type, $settings, $bundles]) {
      FieldStorageConfig::create(['field_name' => $field_name, 'entity_type' => 'node', 'type' => $type, 'settings' => $settings])->save();

      foreach ($bundles as $bundle) {
        FieldConfig::create(['field_name' => $field_name, 'entity_type' => 'node', 'bundle' => $bundle, 'label' => $field_name])->save();
      }
    }
  }

}
