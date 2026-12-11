<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;

/**
 * Reads bundles and configurable fields from the active site.
 */
final class SiteFieldSource implements FieldSourceInterface {

  public function __construct(
    protected readonly EntityTypeBundleInfoInterface $bundleInfo,
    protected readonly EntityFieldManagerInterface $entityFieldManager,
    protected readonly EntityTypeResolverInterface $resolver,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function read(array $entity_type_ids): FieldRegistry {
    $entity_types = [];
    $bundles = [];
    $fields = [];

    foreach ($entity_type_ids as $entity_type_id) {
      $entity_types[] = $this->resolver->entityType($entity_type_id);
      $info = $this->bundleInfo->getBundleInfo($entity_type_id);
      ksort($info);
      $storages = [];
      $carriers = [];
      $labels = [];

      foreach ($info as $bundle => $bundle_info) {
        $bundle = (string) $bundle;
        $bundle_fields = [];

        foreach ($this->entityFieldManager->getFieldDefinitions($entity_type_id, $bundle) as $field_name => $definition) {
          $storage = $definition->getFieldStorageDefinition();

          if ($storage->isBaseField()) {
            continue;
          }

          // A bundle field from hook_entity_bundle_field_info() has no entry
          // in the entity type's storage definitions.
          $storages[$field_name] ??= $storage;
          $bundle_fields[] = (string) $field_name;
          $carriers[$field_name][] = $bundle;
          $labels[$field_name] ??= (string) $definition->getLabel();
        }

        sort($bundle_fields);
        $bundles[] = new Bundle($entity_type_id, $bundle, (string) ($bundle_info['label'] ?? $bundle), $bundle_fields);
      }

      ksort($carriers);

      foreach ($carriers as $field_name => $field_bundles) {
        $storage = $storages[$field_name];
        $target_type = $storage->getSetting('target_type');
        $target_type = is_string($target_type) ? $target_type : NULL;

        $fields[] = new Field(
          $entity_type_id,
          (string) $field_name,
          $labels[$field_name],
          $storage->getType(),
          $storage->getCardinality(),
          $target_type,
          $target_type === NULL ? NULL : $this->resolver->targetInterface($target_type),
          $field_bundles,
        );
      }
    }

    return new FieldRegistry($entity_types, $bundles, $fields);
  }

}
