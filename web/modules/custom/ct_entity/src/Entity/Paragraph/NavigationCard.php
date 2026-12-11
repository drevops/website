<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\LinkFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Navigation card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class NavigationCard extends AbstractParagraph implements
  ImageFieldInterface,
  LinkFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface {

  use ImageFieldTrait;
  use LinkFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_navigation_card';

  /**
   * Checks the 'Show image as icon' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  #[ReadsField('field_c_p_show_image_as_icon')]
  public function getShowImageAsIcon(): bool {
    return $this->getFieldBoolean('field_c_p_show_image_as_icon');
  }

  /**
   * Sets the 'Show image as icon' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  #[ReadsField('field_c_p_show_image_as_icon')]
  public function setShowImageAsIcon(bool $value): static {
    $this->set('field_c_p_show_image_as_icon', $value);

    return $this;
  }

}
