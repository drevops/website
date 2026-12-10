<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Provides the {@see ProjectStatusFieldInterface} methods.
 */
trait ProjectStatusFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getProjectStatus(): ?string {
    return $this->getFieldString('field_do_n_status');
  }

  /**
   * {@inheritdoc}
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
   * {@inheritdoc}
   */
  public function setProjectStatus(?string $value): static {
    $this->set('field_do_n_status', $value);

    return $this;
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
