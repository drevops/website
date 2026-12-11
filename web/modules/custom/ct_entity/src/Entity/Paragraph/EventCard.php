<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\DateRangeFieldInterface;
use Drupal\ct_entity\Entity\LinkFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;

/**
 * Bundle class for the 'Event card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class EventCard extends AbstractParagraph implements
  DateRangeFieldInterface,
  ImageFieldInterface,
  LinkFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  TopicsFieldInterface {

  use DateRangeFieldTrait;
  use ImageFieldTrait;
  use LinkFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event_card';

  /**
   * Gets the 'Location' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_location')]
  public function getLocation(): ?string {
    return $this->getFieldString('field_c_p_location');
  }

  /**
   * Sets the 'Location' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_location')]
  public function setLocation(?string $value): static {
    $this->set('field_c_p_location', $value);

    return $this;
  }

}
