<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Defines a content block with 'field_c_b_social_icons'.
 */
interface SocialIconsFieldInterface {

  /**
   * Gets the entities 'Social links' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getSocialIcons(): array;

  /**
   * Sets the entities 'Social links' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setSocialIcons(array $values): static;

}
