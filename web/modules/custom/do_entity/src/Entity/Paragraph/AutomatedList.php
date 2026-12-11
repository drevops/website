<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList as CtEntityAutomatedList;

/**
 * Bundle class for the 'Automated list' paragraphs type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class AutomatedList extends CtEntityAutomatedList {

  /**
   * Gets the 'Feed description' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getFeedDescription(): ?string {
    return $this->getFieldString('field_c_p_list_feed_description');
  }

  /**
   * Sets the 'Feed description' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setFeedDescription(?string $value): static {
    $this->set('field_c_p_list_feed_description', $value);

    return $this;
  }

  /**
   * Gets the 'Feed slug' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getFeedSlug(): ?string {
    return $this->getFieldString('field_c_p_list_feed_slug');
  }

  /**
   * Sets the 'Feed slug' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setFeedSlug(?string $value): static {
    $this->set('field_c_p_list_feed_slug', $value);

    return $this;
  }

  /**
   * Gets the 'Feed title' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getFeedTitle(): ?string {
    return $this->getFieldString('field_c_p_list_feed_title');
  }

  /**
   * Sets the 'Feed title' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setFeedTitle(?string $value): static {
    $this->set('field_c_p_list_feed_title', $value);

    return $this;
  }

  /**
   * Checks the 'Use topics of the current page' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getListTopicsFromPage(): bool {
    return $this->getFieldBoolean('field_c_p_list_topics_from_page');
  }

  /**
   * Sets the 'Use topics of the current page' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setListTopicsFromPage(bool $value): static {
    $this->set('field_c_p_list_topics_from_page', $value);

    return $this;
  }

}
