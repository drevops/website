<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\paragraphs\ParagraphInterface;

/**
 * Bundle class for the 'Social Links' block type.
 */
class SocialLinks extends AbstractBlockContent implements ThemeFieldInterface {

  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_social_links';

  /**
   * Gets the entities 'Social links' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getSocialIcons(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_b_social_icons'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * Sets the entities 'Social links' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setSocialIcons(array $values): static {
    $this->set('field_c_b_social_icons', array_values($values));

    return $this;
  }

  /**
   * Checks the 'With border' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getWithBorder(): bool {
    return $this->getFieldBoolean('field_c_b_with_border');
  }

  /**
   * Sets the 'With border' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setWithBorder(bool $value): static {
    $this->set('field_c_b_with_border', $value);

    return $this;
  }

}
