<?php

/**
 * @file
 * Helpers for rendering values read from bundle class getters.
 */

declare(strict_types=1);

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityInterface;

/**
 * Filters entities down to those the current user may view.
 *
 * Each entity and its access result are added to the build's cacheability, so
 * a change to either invalidates the rendered output.
 *
 * @param \Drupal\Core\Entity\EntityInterface[] $entities
 *   The entities, as returned by a bundle class getter.
 * @param array $build
 *   The render array the cacheability is applied to.
 *
 * @return \Drupal\Core\Entity\EntityInterface[]
 *   The viewable entities, keyed as given.
 *
 * @template T of \Drupal\Core\Entity\EntityInterface
 * @phpstan-param array<array-key, T> $entities
 * @phpstan-return array<array-key, T>
 */
function _drevops_viewable_entities(array $entities, array &$build): array {
  if ($entities === []) {
    return [];
  }

  $cacheability = CacheableMetadata::createFromRenderArray($build);
  $viewable = [];

  foreach ($entities as $key => $entity) {
    $access = $entity->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    $cacheability->addCacheableDependency($entity);

    if ($access->isAllowed()) {
      $viewable[$key] = $entity;
    }
  }

  $cacheability->applyTo($build);

  return $viewable;
}

/**
 * Returns an entity when the current user may view it.
 *
 * @param \Drupal\Core\Entity\EntityInterface|null $entity
 *   The entity, as returned by a bundle class getter.
 * @param array $build
 *   The render array the cacheability is applied to.
 *
 * @return \Drupal\Core\Entity\EntityInterface|null
 *   The entity, or NULL when there is none or it is not viewable.
 *
 * @template T of \Drupal\Core\Entity\EntityInterface
 * @phpstan-param T|null $entity
 * @phpstan-return T|null
 */
function _drevops_viewable_entity(?EntityInterface $entity, array &$build): ?EntityInterface {
  if (!$entity instanceof EntityInterface) {
    return NULL;
  }

  $viewable = _drevops_viewable_entities([$entity], $build);

  return $viewable === [] ? NULL : reset($viewable);
}

/**
 * Strips markup from a plain text field value.
 *
 * Plain text fields accept markup on input, and the components print these
 * values as text.
 */
function _drevops_plain_text(?string $value): ?string {
  return $value === NULL ? NULL : strip_tags($value);
}
