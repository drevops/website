<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\DateRangeFieldInterface;

/**
 * Bundle class for the 'Alert' content type.
 *
 * @generated bundle_class_generator
 */
class Alert extends AbstractNode implements BodyFieldInterface, DateRangeFieldInterface {

  use BodyFieldTrait;
  use DateRangeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_alert';

  /**
   * Gets the 'Page visibility' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_n_alert_page_visibility')]
  public function getAlertPageVisibility(): ?string {
    return $this->getFieldString('field_c_n_alert_page_visibility');
  }

  /**
   * Sets the 'Page visibility' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_n_alert_page_visibility')]
  public function setAlertPageVisibility(?string $value): static {
    $this->set('field_c_n_alert_page_visibility', $value);

    return $this;
  }

  /**
   * Gets the 'Type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_n_alert_type')]
  public function getAlertType(): ?string {
    return $this->getFieldString('field_c_n_alert_type');
  }

  /**
   * Sets the 'Type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_n_alert_type')]
  public function setAlertType(?string $value): static {
    $this->set('field_c_n_alert_type', $value);

    return $this;
  }

}
