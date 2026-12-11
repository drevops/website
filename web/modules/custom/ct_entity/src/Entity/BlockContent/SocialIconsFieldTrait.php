<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the {@see SocialIconsFieldInterface} methods.
 */
trait SocialIconsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSocialIcons(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_b_social_icons'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setSocialIcons(array $values): static {
    $this->set('field_c_b_social_icons', array_values($values));

    return $this;
  }

}
