<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

use Drupal\user\UserInterface;

/**
 * Bundle class for the '[TEST] Event' content type.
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
  public function setOrganiser(?UserInterface $value): static {
    $this->set('field_bcg_organiser', $value);

    return $this;
  }

}
