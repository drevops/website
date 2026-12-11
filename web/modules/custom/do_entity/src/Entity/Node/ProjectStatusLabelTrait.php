<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Resolves the label of a project's stored status key.
 */
trait ProjectStatusLabelTrait {

  /**
   * Gets the label of the project status.
   *
   * @return string|null
   *   The label of the stored key, the key itself when it is no longer an
   *   allowed value, or NULL when the field is empty.
   */
  public function getProjectStatusLabel(): ?string {
    $key = $this->getProjectStatus();

    if ($key === NULL) {
      return NULL;
    }

    $allowed = $this->getProjectStatusAllowedValues();

    return (string) ($allowed[$key] ?? $key);
  }

  /**
   * Gets the allowed values of the project status, keyed by stored key.
   *
   * @return array<string, string|\Stringable>
   *   The labels, keyed by allowed-value key.
   *
   * @codeCoverageIgnore
   */
  protected function getProjectStatusAllowedValues(): array {
    return options_allowed_values($this->get('field_do_n_status')->getFieldDefinition()->getFieldStorageDefinition(), $this);
  }

}
