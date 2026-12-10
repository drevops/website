<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see ListTopicsFromPageFieldInterface} methods.
 */
trait ListTopicsFromPageFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListTopicsFromPage(): bool {
    return $this->getFieldBoolean('field_c_p_list_topics_from_page');
  }

  /**
   * {@inheritdoc}
   */
  public function setListTopicsFromPage(bool $value): static {
    $this->set('field_c_p_list_topics_from_page', $value);

    return $this;
  }

}
