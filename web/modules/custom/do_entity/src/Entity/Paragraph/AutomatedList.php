<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList as CivicthemeAutomatedList;

/**
 * Bundle class for the 'Automated list' paragraph type, with the site fields.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class AutomatedList extends CivicthemeAutomatedList {

  /**
   * Gets the feed description.
   *
   * @return string|null
   *   The feed description, or NULL when the field is empty.
   */
  public function getFeedDescription(): ?string {
    return $this->getFieldString('field_c_p_list_feed_description');
  }

  /**
   * Sets the feed description.
   *
   * @param string|null $value
   *   The feed description, or NULL to empty the field.
   */
  public function setFeedDescription(?string $value): static {
    $this->set('field_c_p_list_feed_description', $value);

    return $this;
  }

  /**
   * Gets the feed slug.
   *
   * @return string|null
   *   The feed slug, or NULL when the field is empty.
   */
  public function getFeedSlug(): ?string {
    return $this->getFieldString('field_c_p_list_feed_slug');
  }

  /**
   * Sets the feed slug.
   *
   * @param string|null $value
   *   The feed slug, or NULL to empty the field.
   */
  public function setFeedSlug(?string $value): static {
    $this->set('field_c_p_list_feed_slug', $value);

    return $this;
  }

  /**
   * Gets the feed title.
   *
   * @return string|null
   *   The feed title, or NULL when the field is empty.
   */
  public function getFeedTitle(): ?string {
    return $this->getFieldString('field_c_p_list_feed_title');
  }

  /**
   * Sets the feed title.
   *
   * @param string|null $value
   *   The feed title, or NULL to empty the field.
   */
  public function setFeedTitle(?string $value): static {
    $this->set('field_c_p_list_feed_title', $value);

    return $this;
  }

  /**
   * Checks whether the list takes its topics from the page it is placed on.
   *
   * @return bool
   *   TRUE when the list takes its topics from the page it is placed on.
   */
  public function getListTopicsFromPage(): bool {
    return $this->getFieldBoolean('field_c_p_list_topics_from_page');
  }

  /**
   * Sets whether the list takes its topics from the page it is placed on.
   *
   * @param bool $value
   *   TRUE when the list takes its topics from the page it is placed on.
   */
  public function setListTopicsFromPage(bool $value): static {
    $this->set('field_c_p_list_topics_from_page', $value);

    return $this;
  }

}
