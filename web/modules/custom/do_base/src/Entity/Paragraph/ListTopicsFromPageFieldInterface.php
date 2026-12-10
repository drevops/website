<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_topics_from_page'.
 */
interface ListTopicsFromPageFieldInterface {

  /**
   * Checks whether the list takes its topics from the page it is placed on.
   *
   * @return bool
   *   TRUE when the list takes its topics from the page it is placed on.
   */
  public function getListTopicsFromPage(): bool;

  /**
   * Sets whether the list takes its topics from the page it is placed on.
   *
   * @param bool $value
   *   TRUE when the list takes its topics from the page it is placed on.
   *
   * @return $this
   */
  public function setListTopicsFromPage(bool $value): static;

}
