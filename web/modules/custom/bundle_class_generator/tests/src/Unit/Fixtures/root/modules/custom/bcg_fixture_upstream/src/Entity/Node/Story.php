<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

use Drupal\bcg_fixture_upstream\Entity\SubtitleFieldInterface;
use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Bundle class for the 'Story' content type.
 *
 * @generated bundle_class_generator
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
  #[ReadsField('field_fx_author_name')]
  public function getAuthorName(): ?string {
    $value = $this->get('field_fx_author_name');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Author name' value.
   */
  #[ReadsField('field_fx_author_name')]
  public function setAuthorName(?string $value): static {
    $this->set('field_fx_author_name', $value);

    return $this;
  }

  /**
   * Gets the 'Title text' value.
   */
  #[ReadsField('field_fx_title_text')]
  public function getHeadline(): ?string {
    $value = $this->get('field_fx_title_text');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Title text' value.
   */
  #[ReadsField('field_fx_title_text')]
  public function setHeadline(?string $value): static {
    $this->set('field_fx_title_text', $value);

    return $this;
  }

}
