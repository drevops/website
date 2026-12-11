<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'iFrame' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class Iframe extends AbstractParagraph implements BackgroundFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_iframe';

  /**
   * Gets the 'Height' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_height')]
  public function getHeight(): ?string {
    return $this->getFieldString('field_c_p_height');
  }

  /**
   * Sets the 'Height' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_height')]
  public function setHeight(?string $value): static {
    $this->set('field_c_p_height', $value);

    return $this;
  }

  /**
   * Gets the 'URL' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_url')]
  public function getUrl(): ?string {
    return $this->getFieldString('field_c_p_url');
  }

  /**
   * Sets the 'URL' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_url')]
  public function setUrl(?string $value): static {
    $this->set('field_c_p_url', $value);

    return $this;
  }

  /**
   * Gets the 'Width' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_width')]
  public function getWidth(): ?string {
    return $this->getFieldString('field_c_p_width');
  }

  /**
   * Sets the 'Width' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_width')]
  public function setWidth(?string $value): static {
    $this->set('field_c_p_width', $value);

    return $this;
  }

}
