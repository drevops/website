<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ThemeFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\VerticalSpacingFieldTrait;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Divider' paragraphs type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class Divider extends AbstractParagraph implements ImageFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface {

  use ImageFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'divider';

  /**
   * Gets the 'Alignment' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_p_alignment')]
  public function getAlignment(): ?string {
    return $this->getFieldString('field_p_alignment');
  }

  /**
   * Sets the 'Alignment' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_p_alignment')]
  public function setAlignment(?string $value): static {
    $this->set('field_p_alignment', $value);

    return $this;
  }

  /**
   * Gets the 'Size' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_p_size')]
  public function getSize(): ?string {
    return $this->getFieldString('field_p_size');
  }

  /**
   * Sets the 'Size' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_p_size')]
  public function setSize(?string $value): static {
    $this->set('field_p_size', $value);

    return $this;
  }

}
