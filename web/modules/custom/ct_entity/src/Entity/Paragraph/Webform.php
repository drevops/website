<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\webform\WebformInterface;

/**
 * Bundle class for the 'Webform' paragraphs type.
 *
 * @generated bundle_class_generator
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
  #[ReadsField('field_c_p_webform')]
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
  #[ReadsField('field_c_p_webform')]
  public function setWebform(?WebformInterface $value): static {
    $this->set('field_c_p_webform', $value);

    return $this;
  }

}
