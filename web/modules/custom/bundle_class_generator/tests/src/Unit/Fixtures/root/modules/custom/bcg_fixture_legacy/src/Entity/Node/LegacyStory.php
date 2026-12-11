<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_legacy\Entity\Node;

use BcgCore\CoreEntity;

/**
 * Hand-written bundle class for the 'Story' content type.
 */
class LegacyStory extends CoreEntity {

  use LegacyFormatTrait {
    trimText as protected shortenText;
    getTeaser as getIntro;
  }

  /**
   * Constructs the story with an empty subtitle by default.
   *
   * @param array<string, mixed> $values
   *   The field values, keyed by field name.
   */
  public function __construct(array $values = []) {
    parent::__construct($values + ['field_fx_subtitle' => '']);
  }

  /**
   * Gets the subtitle.
   */
  public function getSubtitle(): ?string {
    $value = $this->get('field_fx_subtitle');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Gets the name of the writer.
   */
  public function getWriter(): ?string {
    return $this->field_fx_author_name->value ?? NULL;
  }

  /**
   * Sets the name of the writer.
   */
  public function setWriter(string $value): static {
    $this->set('field_fx_author_name', $value);

    return $this;
  }

  /**
   * Gets the categories.
   *
   * @return list<string>
   *   The categories.
   */
  public function getTags(): array {
    return array_values((array) $this->get('field_fx_categories'));
  }

  /**
   * Gets the tags.
   *
   * @return list<mixed>
   *   The tags.
   */
  public function getLabels(): array {
    return array_values((array) $this->get('field_fx_tags'));
  }

  /**
   * Checks whether the story can be featured.
   */
  public function hasFeatured(): bool {
    return $this->hasField('field_fx_featured');
  }

  /**
   * Gets a summary line built from other methods.
   */
  public function getSummaryLine(): string {
    return $this->shortenText(implode(', ', $this->getTags()));
  }

}
