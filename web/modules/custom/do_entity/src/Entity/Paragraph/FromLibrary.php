<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\paragraphs_library\LibraryItemInterface;

/**
 * Bundle class for the 'From library' paragraphs type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class FromLibrary extends AbstractParagraph {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'from_library';

  /**
   * Gets the entity 'Reusable paragraph' references.
   *
   * @return \Drupal\paragraphs_library\LibraryItemInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getReusableParagraph(): ?LibraryItemInterface {
    $entity = $this->getFieldReferencedEntity('field_reusable_paragraph');

    return $entity instanceof LibraryItemInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'Reusable paragraph' references.
   *
   * @param \Drupal\paragraphs_library\LibraryItemInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setReusableParagraph(?LibraryItemInterface $value): static {
    $this->set('field_reusable_paragraph', $value);

    return $this;
  }

}
