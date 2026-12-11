<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\LinkFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Subject card' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class SubjectCard extends AbstractParagraph implements ImageFieldInterface, LinkFieldInterface, ThemeFieldInterface, TitleFieldInterface {

  use ImageFieldTrait;
  use LinkFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_subject_card';

}
