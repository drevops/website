<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\LinkFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;

/**
 * Bundle class for the 'Promo card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class PromoCard extends AbstractParagraph implements
  ImageFieldInterface,
  LinkFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  TopicsFieldInterface {

  use ImageFieldTrait;
  use LinkFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_promo_card';

  /**
   * Gets the 'Subtitle' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_subtitle')]
  public function getSubtitle(): ?string {
    return $this->getFieldString('field_c_p_subtitle');
  }

  /**
   * Sets the 'Subtitle' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_subtitle')]
  public function setSubtitle(?string $value): static {
    $this->set('field_c_p_subtitle', $value);

    return $this;
  }

}
