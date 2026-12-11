<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Subject reference card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class SubjectCardRef extends AbstractParagraph implements ReferenceFieldInterface, ThemeFieldInterface {

  use ReferenceFieldTrait;
  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_subject_card_ref';

}
