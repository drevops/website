<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\webform\WebformInterface;

/**
 * Bundle class for the 'Webform' paragraphs type.
 */
class Webform extends AbstractParagraph implements BackgroundFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_webform';

  /**
   * Gets the entity 'Webform' references.
   *
   * @return \Drupal\webform\WebformInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getWebform(): ?WebformInterface {
    $entity = $this->getFieldReferencedEntity('field_c_p_webform');

    return $entity instanceof WebformInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'Webform' references.
   *
   * @param \Drupal\webform\WebformInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setWebform(?WebformInterface $value): static {
    $this->set('field_c_p_webform', $value);

    return $this;
  }

}
