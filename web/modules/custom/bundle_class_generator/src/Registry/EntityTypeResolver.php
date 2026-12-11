<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

use Drupal\Core\Config\Entity\ConfigEntityTypeInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Describes entity types from their definitions.
 */
final readonly class EntityTypeResolver implements EntityTypeResolverInterface {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function entityType(string $entity_type_id): EntityTypeInfo {
    $definition = $this->entityTypeManager->getDefinition($entity_type_id, FALSE) ?? throw new \InvalidArgumentException(sprintf('Entity type %s does not exist.', $entity_type_id));
    $bundle_type_id = $definition->getBundleEntityType();
    $bundle_type = $bundle_type_id === NULL ? NULL : $this->entityTypeManager->getDefinition($bundle_type_id, FALSE);
    /** @var class-string $class */
    $class = $definition->getDecoratedClasses()[0] ?? $definition->getClass();

    return new EntityTypeInfo(
      $entity_type_id,
      str_replace(' ', '', ucwords(str_replace('_', ' ', $entity_type_id))),
      $class,
      mb_strtolower((string) $definition->getSingularLabel()),
      $bundle_type === NULL ? 'bundle' : mb_strtolower((string) $bundle_type->getLabel()),
      $bundle_type instanceof ConfigEntityTypeInterface ? $bundle_type->getConfigPrefix() : '',
      $this->interfaceOf($definition),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function targetInterface(string $entity_type_id): ?string {
    $definition = $this->entityTypeManager->getDefinition($entity_type_id, FALSE);

    return $definition === NULL ? NULL : $this->interfaceOf($definition);
  }

  /**
   * Gets the interface generated code type-hints for an entity type.
   *
   * @return class-string
   *   The interface named after the entity class, or EntityInterface.
   */
  protected function interfaceOf(EntityTypeInterface $definition): string {
    $class = $definition->getDecoratedClasses()[0] ?? $definition->getClass();
    $expected = substr($class, strrpos($class, '\\') + 1) . 'Interface';

    // An entity class conventionally implements an interface named after it,
    // such as Node and NodeInterface.
    foreach (class_implements($class) ?: [] as $interface) {
      if (str_ends_with($interface, '\\' . $expected)) {
        return $interface;
      }
    }

    return EntityInterface::class;
  }

}
