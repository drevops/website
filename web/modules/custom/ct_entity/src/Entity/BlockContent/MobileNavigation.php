<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\block\BlockInterface;
use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Mobile Navigation' block type.
 *
 * @generated bundle_class_generator
 */
class MobileNavigation extends AbstractBlockContent implements ThemeFieldInterface {

  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_mobile_navigation';

  /**
   * Gets the entity 'Bottom block' references.
   *
   * @return \Drupal\block\BlockInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  #[ReadsField('field_c_b_bottom')]
  public function getBottom(): ?BlockInterface {
    $entity = $this->getFieldReferencedEntity('field_c_b_bottom');

    return $entity instanceof BlockInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'Bottom block' references.
   *
   * @param \Drupal\block\BlockInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  #[ReadsField('field_c_b_bottom')]
  public function setBottom(?BlockInterface $value): static {
    $this->set('field_c_b_bottom', $value);

    return $this;
  }

  /**
   * Gets the entity 'Top block' references.
   *
   * @return \Drupal\block\BlockInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  #[ReadsField('field_c_b_top')]
  public function getTop(): ?BlockInterface {
    $entity = $this->getFieldReferencedEntity('field_c_b_top');

    return $entity instanceof BlockInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'Top block' references.
   *
   * @param \Drupal\block\BlockInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  #[ReadsField('field_c_b_top')]
  public function setTop(?BlockInterface $value): static {
    $this->set('field_c_b_top', $value);

    return $this;
  }

  /**
   * Gets the 'Trigger text' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_b_trigger_text')]
  public function getTriggerText(): ?string {
    return $this->getFieldString('field_c_b_trigger_text');
  }

  /**
   * Sets the 'Trigger text' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_b_trigger_text')]
  public function setTriggerText(?string $value): static {
    $this->set('field_c_b_trigger_text', $value);

    return $this;
  }

  /**
   * Gets the 'Trigger theme' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_b_trigger_theme')]
  public function getTriggerTheme(): ?string {
    return $this->getFieldString('field_c_b_trigger_theme');
  }

  /**
   * Sets the 'Trigger theme' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_b_trigger_theme')]
  public function setTriggerTheme(?string $value): static {
    $this->set('field_c_b_trigger_theme', $value);

    return $this;
  }

}
