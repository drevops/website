<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\bundle_class_generator\Accessor\AccessorKinds;
use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\FieldRegistry;

/**
 * Resolves a plan against the fields of each layer's source.
 *
 * Resolution never guesses: every disagreement between the plan and the
 * fields is collected and reported with the field, the concept and the fix.
 */
final class PlanResolver {

  /**
   * The problems found so far.
   *
   * @var list<string>
   */
  protected array $errors = [];

  /**
   * Resolves a plan.
   *
   * @param \Drupal\bundle_class_generator\Plan\Plan $plan
   *   The plan.
   * @param array<string, \Drupal\bundle_class_generator\Registry\FieldRegistry> $registries
   *   The fields of each layer's source, keyed by module.
   *
   * @return list<\Drupal\bundle_class_generator\Plan\ResolvedLayer>
   *   The resolved layers, from upstream to site.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the plan and the fields disagree.
   */
  public function resolve(Plan $plan, array $registries): array {
    $this->errors = [];
    $resolved = [];

    foreach ($plan->layers as $layer) {
      $registry = $registries[$layer->module] ?? throw new \InvalidArgumentException(sprintf('No field registry was given for layer %s.', $layer->module));
      $resolved[] = $this->resolveLayer($layer, $registry, $resolved);
    }

    if ($this->errors !== []) {
      throw new PlanException(array_values(array_unique($this->errors)));
    }

    return $resolved;
  }

  /**
   * Resolves 1 layer on top of the layers below it.
   *
   * @param \Drupal\bundle_class_generator\Plan\Layer $layer
   *   The layer.
   * @param \Drupal\bundle_class_generator\Registry\FieldRegistry $registry
   *   The fields of its source.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedLayer> $lower
   *   The resolved layers below it.
   */
  protected function resolveLayer(Layer $layer, FieldRegistry $registry, array $lower): ResolvedLayer {
    foreach (array_keys($layer->entityTypes) as $entity_type_id) {
      if (!isset($registry->entityTypes()[$entity_type_id])) {
        $this->errors[] = sprintf('Layer %s lists entity type %s, which its source does not cover.', $layer->module, $entity_type_id);
      }
    }

    foreach ($layer->manual as $name) {
      if (!isset($layer->concepts[$name])) {
        $this->errors[] = sprintf('Layer %s marks concept %s as manual, but declares no such concept.', $layer->module, $name);
      }
    }

    $concepts = $this->resolveConcepts($layer, $registry, $lower);
    $this->checkUnclaimedFields($layer, $registry, $concepts, $lower);
    $available = $concepts;

    foreach ($lower as $below) {
      $available += $below->concepts;
    }

    ksort($available);
    $bundles = [];
    $entity_type_ids = array_keys($layer->entityTypes);
    sort($entity_type_ids);

    foreach ($entity_type_ids as $entity_type_id) {
      foreach ($registry->bundles($entity_type_id) as $bundle) {
        $parent = $this->lowerClass($bundle, $lower);
        $owned = array_values(array_filter($bundle->fields, fn(string $field_name): bool => $this->owner($entity_type_id, $field_name, $lower) === NULL && !$layer->excludes($field_name)));
        $key = $bundle->key();

        if ($parent !== NULL && $owned === [] && !isset($layer->traits[$key]) && !isset($layer->classNames[$key])) {
          continue;
        }

        $bundles[] = $parent === NULL ? $this->resolveBundle($layer, $registry, $bundle, $available, NULL) : $this->resolveBundle($layer, $registry, $bundle, $concepts, $parent, $owned);
      }
    }

    return new ResolvedLayer($layer, $registry, $concepts, $bundles);
  }

  /**
   * Resolves the concepts a layer declares.
   *
   * @param \Drupal\bundle_class_generator\Plan\Layer $layer
   *   The layer.
   * @param \Drupal\bundle_class_generator\Registry\FieldRegistry $registry
   *   The fields of its source.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedLayer> $lower
   *   The resolved layers below it.
   *
   * @return array<string, \Drupal\bundle_class_generator\Plan\ResolvedConcept>
   *   The resolved concepts, keyed by name.
   */
  protected function resolveConcepts(Layer $layer, FieldRegistry $registry, array $lower): array {
    $concepts = [];

    foreach ($layer->concepts as $name => $concept) {
      foreach ($lower as $below) {
        if (isset($below->concepts[$name])) {
          $this->errors[] = sprintf('Layer %s declares concept %s, which layer %s already declares. Rename one of them.', $layer->module, $name, $below->layer->module);
        }
      }

      if ($concept->scope !== Concept::SHARED && !isset($layer->entityTypes[$concept->scope])) {
        $this->errors[] = sprintf('Concept %s has scope %s. Use "shared" or an entity type of layer %s.', $name, $concept->scope, $layer->module);
      }

      $accessors = [];

      foreach ($concept->methods as $method => $by_type) {
        $first = NULL;

        foreach ($by_type as $entity_type_id => $field_name) {
          $field = $registry->field($entity_type_id, $field_name);

          if ($field === NULL) {
            $this->errors[] = sprintf("Concept %s names %s.%s, which the source of layer %s does not ship. Remove it from the concept.", $name, $entity_type_id, $field_name, $layer->module);
            continue;
          }

          $owner = $this->owner($entity_type_id, $field_name, $lower);

          if ($owner !== NULL) {
            $this->errors[] = sprintf('Concept %s names %s.%s, which layer %s owns. Declare the concept in that layer.', $name, $entity_type_id, $field_name, $owner);
            continue;
          }

          $kind = $this->kind($field);
          $first ??= $field;

          if ($kind !== NULL && ($kind !== $this->kind($first) || $field->targetInterface !== $first->targetInterface)) {
            $this->errors[] = sprintf('Concept %s reads %s with different field types. Split it into a concept per entity type.', $name, $method);
          }

          $this->checkCoreMethod($registry, $entity_type_id, $method);
          $accessors[$entity_type_id][] = new Accessor($field, $method, $kind ?? '', $this->idGetter($layer, $field, $kind));
        }
      }

      $concepts[$name] = new ResolvedConcept($concept, $layer->module, in_array($name, $layer->manual, TRUE), $accessors);
    }

    return $concepts;
  }

  /**
   * Reports fields more than 1 bundle carries that belong to no concept.
   *
   * @param \Drupal\bundle_class_generator\Plan\Layer $layer
   *   The layer.
   * @param \Drupal\bundle_class_generator\Registry\FieldRegistry $registry
   *   The fields of its source.
   * @param array<string, \Drupal\bundle_class_generator\Plan\ResolvedConcept> $concepts
   *   The concepts the layer declares.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedLayer> $lower
   *   The resolved layers below it.
   */
  protected function checkUnclaimedFields(Layer $layer, FieldRegistry $registry, array $concepts, array $lower): void {
    $claimed = [];

    foreach ($concepts as $concept) {
      foreach ($concept->accessors as $accessors) {
        foreach ($accessors as $accessor) {
          $claimed[$accessor->field->key()] = TRUE;
        }
      }
    }

    foreach (array_keys($layer->entityTypes) as $entity_type_id) {
      foreach ($registry->fields($entity_type_id) as $field) {
        if (count($field->bundles) > 1 && !isset($claimed[$field->key()]) && !$layer->excludes($field->name) && $this->owner($entity_type_id, $field->name, $lower) === NULL) {
          $this->errors[] = sprintf('%s is on %d bundles but in no concept. Add it to a concept of layer %s.', $field->key(), count($field->bundles), $layer->module);
        }
      }
    }
  }

  /**
   * Resolves the class a layer generates for 1 bundle.
   *
   * @param \Drupal\bundle_class_generator\Plan\Layer $layer
   *   The layer.
   * @param \Drupal\bundle_class_generator\Registry\FieldRegistry $registry
   *   The fields of its source.
   * @param \Drupal\bundle_class_generator\Registry\Bundle $bundle
   *   The bundle.
   * @param array<string, \Drupal\bundle_class_generator\Plan\ResolvedConcept> $concepts
   *   The concepts the class may use, keyed by name.
   * @param \Drupal\bundle_class_generator\Plan\ResolvedBundle|null $parent
   *   The lower layer's class the class overrides, or NULL.
   * @param list<string>|null $fields
   *   The fields the class covers, or NULL for every field of the bundle.
   */
  protected function resolveBundle(Layer $layer, FieldRegistry $registry, Bundle $bundle, array $concepts, ?ResolvedBundle $parent, ?array $fields = NULL): ResolvedBundle {
    $fields = array_values(array_filter($fields ?? $bundle->fields, static fn(string $field_name): bool => !$layer->excludes($field_name)));
    $used = [];
    $covered = [];
    $partial = [];

    foreach ($concepts as $name => $concept) {
      $names = array_map(static fn(Accessor $accessor): string => $accessor->field->name, $concept->accessors[$bundle->entityType] ?? []);
      $carried = array_intersect($names, $fields);

      if ($carried === []) {
        continue;
      }

      if (count($carried) !== count($names)) {
        $partial[$name] = $carried;
        continue;
      }

      $used[] = $concept;
      $covered = array_merge($covered, $names);
    }

    // A field can belong to more than 1 concept, so a partial match is only
    // an error when no fully carried concept covers its fields.
    foreach ($partial as $name => $carried) {
      if (array_diff($carried, $covered) !== []) {
        $this->errors[] = sprintf('%s carries only part of concept %s: %s. Split the concept, or add the missing fields to the bundle.', $bundle->key(), $name, implode(', ', $carried));
      }
    }

    $plain = [];

    foreach (array_diff($fields, $covered) as $field_name) {
      $field = $registry->field($bundle->entityType, $field_name);

      if ($field === NULL) {
        continue;
      }

      $method = Naming::methodName($layer, $bundle->entityType, $field_name);
      $this->checkCoreMethod($registry, $bundle->entityType, $method);
      $kind = $this->kind($field);
      $plain[] = new Accessor($field, $method, $kind ?? '', $this->idGetter($layer, $field, $kind));
    }

    $traits = [];

    foreach ($layer->traits[$bundle->key()] ?? [] as $trait) {
      $fqcn = str_contains($trait, '\\') ? ltrim($trait, '\\') : $layer->namespace . '\\' . $registry->entityType($bundle->entityType)->namespace . '\\' . $trait;

      if (!trait_exists($fqcn)) {
        $this->errors[] = sprintf('%s lists the hand-written trait %s, which does not exist. Create it before generating.', $bundle->key(), $fqcn);
      }

      $traits[] = $fqcn;
    }

    return new ResolvedBundle($layer->module, $bundle, Naming::className($layer, $bundle->entityType, $bundle->name), $parent, $used, $plain, $traits);
  }

  /**
   * Finds the class the nearest lower layer generates for a bundle.
   *
   * @param \Drupal\bundle_class_generator\Registry\Bundle $bundle
   *   The bundle.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedLayer> $lower
   *   The resolved layers below.
   */
  protected function lowerClass(Bundle $bundle, array $lower): ?ResolvedBundle {
    foreach (array_reverse($lower) as $below) {
      foreach ($below->bundles as $resolved) {
        if ($resolved->bundle->key() === $bundle->key()) {
          return $resolved;
        }
      }
    }

    return NULL;
  }

  /**
   * Finds the lower layer that owns a field.
   *
   * A field belongs to the lowest layer whose source ships it.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $field_name
   *   The field name.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedLayer> $lower
   *   The resolved layers below.
   *
   * @return string|null
   *   The module of the owning layer, or NULL when no lower layer ships it.
   */
  protected function owner(string $entity_type_id, string $field_name, array $lower): ?string {
    foreach ($lower as $below) {
      if (isset($below->layer->entityTypes[$entity_type_id]) && $below->registry->field($entity_type_id, $field_name) instanceof Field) {
        return $below->layer->module;
      }
    }

    return NULL;
  }

  /**
   * Gets the accessor kind of a field, recording an error when it has none.
   */
  protected function kind(Field $field): ?string {
    try {
      return AccessorKinds::kind($field);
    }
    catch (\DomainException $exception) {
      $this->errors[] = sprintf('%s: %s Exclude the field, or add a kind for it.', $field->key(), $exception->getMessage());

      return NULL;
    }
  }

  /**
   * Gets the target ID getter of a field, recording an error when invalid.
   *
   * Only the 'entities' accessor template renders a target ID getter.
   */
  protected function idGetter(Layer $layer, Field $field, ?string $kind): ?string {
    $id_getter = $layer->idGetters[$field->name] ?? NULL;

    if ($id_getter !== NULL && $kind !== NULL && $kind !== 'entities') {
      $this->errors[] = sprintf('%s has the ID getter %s, but only multi-value reference fields have one. Remove it from the plan.', $field->key(), $id_getter);
    }

    return $id_getter;
  }

  /**
   * Records an error when a getter or setter would replace a core method.
   */
  protected function checkCoreMethod(FieldRegistry $registry, string $entity_type_id, string $method): void {
    $core = $registry->entityType($entity_type_id)->coreClass;

    foreach (['get', 'set'] as $verb) {
      if (method_exists($core, $verb . $method)) {
        $this->errors[] = sprintf('%s::%s%s() exists. Give the method another name in the plan.', $core, $verb, $method);
      }
    }
  }

}
