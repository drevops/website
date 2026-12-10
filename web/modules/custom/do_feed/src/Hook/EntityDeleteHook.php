<?php

declare(strict_types=1);

namespace Drupal\do_feed\Hook;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\do_entity\Entity\Paragraph\FeedListInterface;
use Drupal\do_feed\FeedUrlBuilderInterface;

/**
 * Cleans up path aliases when feed-enabled paragraphs are deleted.
 */
final readonly class EntityDeleteHook {

  public function __construct(
    protected FeedUrlBuilderInterface $feedUrlBuilder,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_entity_delete() for paragraph entities.
   */
  #[Hook('entity_delete')]
  public function delete(EntityInterface $entity): void {
    if (!$entity instanceof FeedListInterface || empty($entity->getFeedSlug())) {
      return;
    }

    $alias_path = $this->feedUrlBuilder->buildAliasPath($entity);
    $alias_storage = $this->entityTypeManager->getStorage('path_alias');
    $existing = $alias_storage->loadByProperties(['alias' => $alias_path]);

    foreach ($existing as $alias) {
      $alias->delete();
    }
  }

}
