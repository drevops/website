<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\user\UserInterface;

/**
 * Bundle class for the '[TEST] Event' content type.
 *
 * @generated bundle_class_generator
 */
class Event extends AbstractNode implements SubtitleFieldInterface {

  use SubtitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'bcg_event';

  /**
   * Gets the entity '[TEST] Organiser' references.
   *
   * @return \Drupal\user\UserInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  #[ReadsField('field_bcg_organiser')]
  public function getOrganiser(): ?UserInterface {
    $entity = $this->getFieldReferencedEntity('field_bcg_organiser');

    return $entity instanceof UserInterface ? $entity : NULL;
  }

  /**
   * Sets the entity '[TEST] Organiser' references.
   *
   * @param \Drupal\user\UserInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  #[ReadsField('field_bcg_organiser')]
  public function setOrganiser(?UserInterface $value): static {
    $this->set('field_bcg_organiser', $value);

    return $this;
  }

}
