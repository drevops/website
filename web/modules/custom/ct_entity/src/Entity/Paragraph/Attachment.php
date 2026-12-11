<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\media\MediaInterface;

/**
 * Bundle class for the 'Attachment' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class Attachment extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_attachment';

  /**
   * Gets the entities 'Attachments' references.
   *
   * @return \Drupal\media\MediaInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_p_attachments')]
  public function getAttachments(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_attachments'), static fn(mixed $entity): bool => $entity instanceof MediaInterface);
  }

  /**
   * Sets the entities 'Attachments' references.
   *
   * @param \Drupal\media\MediaInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_p_attachments')]
  public function setAttachments(array $values): static {
    $this->set('field_c_p_attachments', array_values($values));

    return $this;
  }

}
