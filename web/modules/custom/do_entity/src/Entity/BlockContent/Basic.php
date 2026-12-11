<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\BlockContent;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\BlockContent\AbstractBlockContent;

/**
 * Bundle class for the 'Basic block' block type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'block_content',
  bundle: self::BUNDLE,
)]
class Basic extends AbstractBlockContent {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'basic';

  /**
   * Gets the 'Body' markup.
   *
   * @return string|null
   *   The unfiltered markup, or NULL when the field is empty.
   */
  #[ReadsField('body')]
  public function getBody(): ?string {
    return $this->getFieldString('body');
  }

  /**
   * Sets the 'Body' markup.
   *
   * @param string|null $value
   *   The markup, or NULL to empty the field.
   * @param string|null $format
   *   The text format ID, or NULL for the fallback format.
   */
  #[ReadsField('body')]
  public function setBody(?string $value, ?string $format = NULL): static {
    $this->set('body', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

}
