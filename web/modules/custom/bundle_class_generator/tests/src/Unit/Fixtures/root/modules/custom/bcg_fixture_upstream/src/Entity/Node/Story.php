<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

use Drupal\bcg_fixture_upstream\Entity\SubtitleFieldInterface;

/**
 * Bundle class for the 'Story' content type.
 */
class Story extends AbstractNode implements SubtitleFieldInterface, TagsFieldInterface {

  use SubtitleFieldTrait;
  use TagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const ?string BUNDLE = 'fx_story';

  /**
   * Gets the 'Author name' value.
   */
  public function getAuthorName(): ?string {
    $value = $this->get('field_fx_author_name');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Author name' value.
   */
  public function setAuthorName(?string $value): static {
    $this->set('field_fx_author_name', $value);

    return $this;
  }

  /**
   * Gets the 'Title text' value.
   */
  public function getHeadline(): ?string {
    $value = $this->get('field_fx_title_text');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Title text' value.
   */
  public function setHeadline(?string $value): static {
    $this->set('field_fx_title_text', $value);

    return $this;
  }

}
