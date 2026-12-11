<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\webform\WebformInterface;

/**
 * Provides the {@see WebformFieldInterface} methods.
 */
trait WebformFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getWebform(): ?WebformInterface {
    $entity = $this->getFieldReferencedEntity('field_c_p_webform');

    return $entity instanceof WebformInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setWebform(?WebformInterface $value): static {
    $this->set('field_c_p_webform', $value);

    return $this;
  }

}
