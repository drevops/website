<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

/**
 * Bundle class for the 'Home' content type.
 */
final class LandingPage extends AbstractNode {

  /**
   * {@inheritdoc}
   */
  public const ?string BUNDLE = 'fx_home';

  /**
   * Gets the 'Hero' value.
   */
  public function getHero(): ?string {
    $value = $this->get('field_fx_hero');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Hero' value.
   */
  public function setHero(?string $value): static {
    $this->set('field_fx_hero', $value);

    return $this;
  }

}
