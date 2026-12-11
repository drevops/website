<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Bundle class for the '[TEST] Story' content type.
 *
 * @generated bundle_class_generator
 */
class Story extends AbstractNode implements SubtitleFieldInterface {

  use SubtitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'bcg_story';

  /**
   * Checks the '[TEST] Featured' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  #[ReadsField('field_bcg_featured')]
  public function getFeatured(): bool {
    return $this->getFieldBoolean('field_bcg_featured');
  }

  /**
   * Sets the '[TEST] Featured' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  #[ReadsField('field_bcg_featured')]
  public function setFeatured(bool $value): static {
    $this->set('field_bcg_featured', $value);

    return $this;
  }

}
