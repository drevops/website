<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Slider reference slide' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class SliderSlideRef extends AbstractParagraph implements ImagePositionFieldInterface, ReferenceFieldInterface, ThemeFieldInterface {

  use ImagePositionFieldTrait;
  use ReferenceFieldTrait;
  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider_slide_ref';

  /**
   * Gets the 'Link text' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_link_text')]
  public function getLinkText(): ?string {
    return $this->getFieldString('field_c_p_link_text');
  }

  /**
   * Sets the 'Link text' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_link_text')]
  public function setLinkText(?string $value): static {
    $this->set('field_c_p_link_text', $value);

    return $this;
  }

}
